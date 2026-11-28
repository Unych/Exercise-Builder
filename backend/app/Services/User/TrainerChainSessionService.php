<?php

namespace App\Services\User;

use App\Exceptions\TrainerChainSessionException;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use App\Repositories\TrainerChainSessionRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TrainerChainSessionService
{
    public function __construct(
        private readonly TrainerChainSessionRepository $trainerChainSessionRepository,
    ) {}

    public function startChainSession(TrainerChain $chain): TrainerChainSession
    {
        if ($chain->is_active !== true) {
            Log::warning('Inactive trainer chain start attempt', [
                'chain_id' => $chain->id,
                'user_id' => Auth::id(),
            ]);

            throw new TrainerChainSessionException('Trainer chain is inactive');
        }

        $existing = $this->trainerChainSessionRepository->findActive($chain->id, Auth::id());

        if ($existing) {
            return $existing;
        }

        return $this->trainerChainSessionRepository->create([
            'user_id' => Auth::id(),
            'trainer_chain_id' => $chain->id,
            'session_token' => Str::uuid()->toString(),
            'started_at' => now(),
            'status' => true,
            'total_correct' => 0,
            'total_questions' => 0,
            'total_time' => 0,
        ]);
    }

    public function startChainSessionItem(
        TrainerChain $chain,
        string $token,
        Trainer $trainer
    ): TrainerChainSessionItem {

        $session = $this->getActiveSession($chain, $token);

        $trainerIds = $chain->trainers ?? [];

        if (! in_array($trainer->id, $trainerIds, true)) {
            throw new TrainerChainSessionException('Trainer does not belong to this chain');
        }

        $activeItem = $this->trainerChainSessionRepository->findUnfinishedItemForSession($session->id);

        if ($activeItem && $activeItem->trainer_id !== $trainer->id) {
            throw new TrainerChainSessionException('Another chain item is already in progress');
        }

        $completedTrainerIds = $this->trainerChainSessionRepository->completedTrainerIds($session->id);

        $expectedTrainerId = $trainerIds[count($completedTrainerIds)] ?? null;

        if ($expectedTrainerId !== $trainer->id) {
            throw new TrainerChainSessionException('Trainer order violation in chain');
        }

        if ($activeItem) {
            return $activeItem;
        }

        return $this->trainerChainSessionRepository->createItem([
            'chain_session_id' => $session->id,
            'trainer_id' => $trainer->id,
            'started_at' => now(),
            'correct_answers' => 0,
            'total_answers' => 0,
            'time_spent' => 0,
            'is_completed' => false,
        ]);
    }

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

        $item = $this->trainerChainSessionRepository->findUnfinishedItemForTrainer($session->id, $trainer->id);

        if (! $item) {
            throw new TrainerChainSessionException('Chain session item not started');
        }

        $item->finished_at = now();
        $item->time_spent = $item->started_at
            ? $item->started_at->diffInSeconds(now())
            : 0;
        $item->correct_answers = $correct;
        $item->total_answers = $total;
        $item->is_completed = true;

        $this->trainerChainSessionRepository->saveItem($item);

        return $item;
    }

    public function finishChainSession(
        TrainerChain $chain,
        string $token
    ): TrainerChainSession {

        $session = $this->getActiveSession($chain, $token);

        $items = $this->trainerChainSessionRepository->items($session->id);

        if ($items->isEmpty()) {
            throw new TrainerChainSessionException('Cannot finish empty chain session');
        }

        $session->total_correct = $items->sum('correct_answers');
        $session->total_questions = $items->sum('total_answers');
        $session->total_time = $items->sum('time_spent');
        $session->finished_at = now();
        $session->status = false;

        $this->trainerChainSessionRepository->save($session);

        return $session;
    }

    private function getActiveSession(
        TrainerChain $chain,
        string $token
    ): TrainerChainSession {

        $session = $this->trainerChainSessionRepository->findActiveByToken($chain->id, Auth::id(), $token);

        if (! $session) {
            throw new TrainerChainSessionException('Active chain session not found');
        }

        return $session;
    }

    public function getActiveChainSession(TrainerChain $chain): ?array
    {
        $session = $this->trainerChainSessionRepository->findActive($chain->id, Auth::id());

        if ($session === null) {
            return null;
        }

        $activeItem = $this->trainerChainSessionRepository->findFirstUnfinishedItemById($session->id);

        return [
            'session' => $session,
            'current_item' => $activeItem,
        ];
    }

    public function getFinishedChainResult(TrainerChain $trainerChain): array
    {
        $session = $this->trainerChainSessionRepository->latestFinished($trainerChain->id, Auth::id());

        if ($session === null) {
            throw new TrainerChainSessionException('Chain results not found');
        }

        if ($session->items->isEmpty()) {
            throw new TrainerChainSessionException('Chain has no completed trainers');
        }

        return [
            'session' => $session,
            'items' => $session->items,
        ];
    }
}
