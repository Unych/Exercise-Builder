<?php

namespace App\Services\User;

use App\Exceptions\TrainerChainSessionException;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TrainerChainSessionService
{

    public function startChainSession(TrainerChain $chain): TrainerChainSession
    {
        if ($chain->is_active !== true) {
            Log::warning('Inactive trainer chain start attempt', [
                'chain_id' => $chain->id,
                'user_id'  => Auth::id(),
            ]);

            throw new TrainerChainSessionException('Trainer chain is inactive');
        }

        $existing = TrainerChainSession::where('trainer_chain_id', $chain->id)
            ->where('user_id', Auth::id())
            ->where('status', true)
            ->first();

        if ($existing) {
            return $existing;
        }

        return TrainerChainSession::create([
            'user_id'          => Auth::id(),
            'trainer_chain_id' => $chain->id,
            'session_token'    => Str::uuid()->toString(),
            'started_at'       => now(),
            'status'           => true,
            'total_correct'    => 0,
            'total_questions'  => 0,
            'total_time'       => 0,
        ]);
    }

    /**
     * Старт упражнения в цепочке
     */
    public function startChainSessionItem(
        TrainerChain $chain,
        string $token,
        Trainer $trainer
    ): TrainerChainSessionItem {

        $session = $this->getActiveSession($chain, $token);

        $trainerIds = $chain->trainers ?? [];

        if (!in_array($trainer->id, $trainerIds, true)) {
            throw new TrainerChainSessionException('Trainer does not belong to this chain');
        }

        $activeItem = TrainerChainSessionItem::where('chain_session_id', $session->id)
            ->where('is_completed', false)
            ->first();

        if ($activeItem && $activeItem->trainer_id !== $trainer->id) {
            throw new TrainerChainSessionException('Another chain item is already in progress');
        }

        $completedTrainerIds = TrainerChainSessionItem::where('chain_session_id', $session->id)
            ->where('is_completed', true)
            ->pluck('trainer_id')
            ->all();

        $expectedTrainerId = $trainerIds[count($completedTrainerIds)] ?? null;

        if ($expectedTrainerId !== $trainer->id) {
            throw new TrainerChainSessionException('Trainer order violation in chain');
        }

        if ($activeItem) {
            return $activeItem;
        }

        return TrainerChainSessionItem::create([
            'chain_session_id' => $session->id,
            'trainer_id'       => $trainer->id,
            'started_at'       => now(),
            'correct_answers'  => 0,
            'total_answers'    => 0,
            'time_spent'       => 0,
            'is_completed'     => false,
        ]);
    }

    /**
     * Завершение упражнения в цепочке
     */
    public function finishChainSessionItem(
        TrainerChain $chain,
        Trainer $trainer,
        string $token,
        int $correct,
        int $total
    ): TrainerChainSessionItem {

        if ($correct < 0 || $total < 0 || $correct > $total) {
            throw new TrainerChainSessionException('Invalid answers statistics');
        }

        $session = $this->getActiveSession($chain, $token);

        $item = TrainerChainSessionItem::where('chain_session_id', $session->id)
            ->where('trainer_id', $trainer->id)
            ->where('is_completed', false)
            ->first();

        if (!$item) {
            throw new TrainerChainSessionException('Chain session item not started');
        }

        $item->finished_at     = now();
        $item->time_spent      = $item->started_at
            ? $item->started_at->diffInSeconds(now())
            : 0;
        $item->correct_answers = $correct;
        $item->total_answers   = $total;
        $item->is_completed    = true;

        $item->save();

        return $item;
    }

    /**
     * Завершение всей цепочки
     */
    public function finishChainSession(
        TrainerChain $chain,
        string $token
    ): TrainerChainSession {

        $session = $this->getActiveSession($chain, $token);

        $items = TrainerChainSessionItem::where('chain_session_id', $session->id)->get();

        if ($items->isEmpty()) {
            throw new TrainerChainSessionException('Cannot finish empty chain session');
        }

        $session->total_correct   = $items->sum('correct_answers');
        $session->total_questions = $items->sum('total_answers');
        $session->total_time      = $items->sum('time_spent');
        $session->finished_at     = now();
        $session->status          = false;

        $session->save();

        return $session;
    }

    private function getActiveSession(
        TrainerChain $chain,
        string $token
    ): TrainerChainSession {

        $session = TrainerChainSession::where('session_token', $token)
            ->where('trainer_chain_id', $chain->id)
            ->where('user_id', Auth::id())
            ->where('status', true)
            ->first();

        if (!$session) {
            throw new TrainerChainSessionException('Active chain session not found');
        }

        return $session;
    }

    public function getActiveChainSession(TrainerChain $chain): ?array
    {
        $session = TrainerChainSession::query()
            ->where('trainer_chain_id', $chain->id)
            ->where('user_id', Auth::id())
            ->where('status', 1)
            ->first();

        if ($session === null) {
            return null;
        }

        $activeItem = TrainerChainSessionItem::query()
            ->where('chain_session_id', $session->id)
            ->where('is_completed', false)
            ->orderBy('id')
            ->first();

        return [
            'session'      => $session,
            'current_item' => $activeItem,
        ];
    }

    public function getFinishedChainResult(TrainerChain $trainerChain): array
    {
        $session = TrainerChainSession::query()
            ->where('trainer_chain_id', $trainerChain->id)
            ->where('user_id', Auth::id())
            ->where('status', false)
            ->whereNotNull('finished_at')
            ->with(['items.trainer'])
            ->orderByDesc('finished_at')
            ->first();

        if ($session === null) {
            throw new TrainerChainSessionException('Chain results not found');
        }

        if ($session->items->isEmpty()) {
            throw new TrainerChainSessionException('Chain has no completed trainers');
        }

        return [
            'session' => $session,
            'items'   => $session->items,
        ];
    }
}
