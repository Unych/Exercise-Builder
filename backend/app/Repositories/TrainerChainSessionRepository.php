<?php

namespace App\Repositories;

use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TrainerChainSessionRepository
{
    public function findActive(int $chainId, int $userId): ?TrainerChainSession
    {
        return TrainerChainSession::where('trainer_chain_id', $chainId)
            ->where('user_id', $userId)
            ->where('status', true)
            ->first();
    }

    public function create(array $data): TrainerChainSession
    {
        return TrainerChainSession::create($data);
    }

    public function createItem(array $data): TrainerChainSessionItem
    {
        return TrainerChainSessionItem::create($data);
    }

    public function findUnfinishedItemForSession(int $sessionId): ?TrainerChainSessionItem
    {
        return TrainerChainSessionItem::where('chain_session_id', $sessionId)
            ->where('is_completed', false)
            ->first();
    }

    public function completedTrainerIds(int $sessionId): array
    {
        return TrainerChainSessionItem::where('chain_session_id', $sessionId)
            ->where('is_completed', true)
            ->pluck('trainer_id')
            ->all();
    }

    public function findUnfinishedItemForTrainer(int $sessionId, int $trainerId): ?TrainerChainSessionItem
    {
        return TrainerChainSessionItem::where('chain_session_id', $sessionId)
            ->where('trainer_id', $trainerId)
            ->where('is_completed', false)
            ->first();
    }

    public function items(int $sessionId): Collection
    {
        return TrainerChainSessionItem::where('chain_session_id', $sessionId)->get();
    }

    public function findActiveByToken(int $chainId, int $userId, string $token): ?TrainerChainSession
    {
        return TrainerChainSession::where('session_token', $token)
            ->where('trainer_chain_id', $chainId)
            ->where('user_id', $userId)
            ->where('status', true)
            ->first();
    }

    public function findFirstUnfinishedItemById(int $sessionId): ?TrainerChainSessionItem
    {
        return TrainerChainSessionItem::query()
            ->where('chain_session_id', $sessionId)
            ->where('is_completed', false)
            ->orderBy('id')
            ->first();
    }

    public function latestFinished(int $chainId, int $userId): ?TrainerChainSession
    {
        return TrainerChainSession::query()
            ->where('trainer_chain_id', $chainId)
            ->where('user_id', $userId)
            ->where('status', false)
            ->whereNotNull('finished_at')
            ->with(['items.trainer'])
            ->orderByDesc('finished_at')
            ->first();
    }

    public function save(TrainerChainSession $session): void
    {
        $session->save();
    }

    public function saveItem(TrainerChainSessionItem $item): void
    {
        $item->save();
    }

    public function countFinishedSessions(int $chainId, int $userId): int
    {
        return TrainerChainSession::query()
            ->where('trainer_chain_id', $chainId)
            ->where('user_id', $userId)
            ->whereNotNull('finished_at')
            ->count();
    }

    public function countFinishedSessionsByChain(array $chainIds, int $userId): Collection
    {
        return TrainerChainSession::query()
            ->selectRaw('trainer_chain_id, COUNT(*) as completed_count')
            ->whereIn('trainer_chain_id', $chainIds)
            ->where('user_id', $userId)
            ->whereNotNull('finished_at')
            ->groupBy('trainer_chain_id')
            ->pluck('completed_count', 'trainer_chain_id');
    }

    public function paginateUserHistory(int $userId, int $perPage = 20): LengthAwarePaginator
    {
        return TrainerChainSessionItem::query()
            ->select([
                'id',
                'trainer_id',
                'chain_session_id',
                'finished_at',
                'time_spent',
                'correct_answers',
                'total_answers',
            ])
            ->where('is_completed', true)
            ->whereNotNull('finished_at')
            ->whereHas('session', function ($query) use ($userId) {
                $query
                    ->where('user_id', $userId)
                    ->where('status', 0); // завершённая сессия
            })
            ->with([
                'trainer:id,name,description,type,category',
            ])
            ->orderByDesc('finished_at')
            ->paginate($perPage);
    }

    private function statisticsQuery()
    {
        return TrainerChainSession::query()
            ->whereNotNull('finished_at')
            ->whereHas('items')
            ->orderByDesc('id')
            ->with([
                'user:id,name',
                'chain:id,name,grade_range_id',
                'chain.gradeRange:id,label',
                'items' => function ($query) {
                    $query->orderBy('id');
                },
                'items.trainer:id,name,type,category',
            ]);
    }

    public function paginateStatistics(int $perPage): LengthAwarePaginator
    {
        return $this->statisticsQuery()->paginate($perPage);
    }

    public function chunkStatistics(int $size, callable $callback): void
    {
        $this->statisticsQuery()->chunkById($size, $callback);
    }

    public function trainerStatistics(int $trainerId): Collection
    {
        return TrainerChainSessionItem::query()
            ->where('trainer_chain_session_items.trainer_id', $trainerId)
            ->where('trainer_chain_session_items.is_completed', true)
            ->join('trainer_chain_sessions', 'trainer_chain_session_items.chain_session_id', '=', 'trainer_chain_sessions.id')
            ->join('users', 'trainer_chain_sessions.user_id', '=', 'users.id')
            ->groupBy('trainer_chain_sessions.user_id', 'users.name')
            ->selectRaw('trainer_chain_sessions.user_id as user_id')
            ->selectRaw('users.name as user_name')
            ->selectRaw('COUNT(trainer_chain_session_items.id) as sessions_count')
            ->selectRaw('MAX(trainer_chain_session_items.correct_answers) as best_score')
            ->selectRaw('AVG(CASE WHEN trainer_chain_session_items.total_answers > 0
                                       THEN trainer_chain_session_items.correct_answers / trainer_chain_session_items.total_answers
                                       ELSE 0 END) as average_score')
            ->selectRaw('MAX(trainer_chain_session_items.finished_at) as last_session_date')
            ->get();
    }

    public function hasTrainerItems(int $trainerId): bool
    {
        return TrainerChainSessionItem::where('trainer_id', $trainerId)->exists();
    }
}
