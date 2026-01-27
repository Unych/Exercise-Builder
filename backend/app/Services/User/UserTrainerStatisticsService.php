<?php

namespace App\Services\User;

use App\Models\TrainerChainSessionItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserTrainerStatisticsService
{
    public function history(int $userId, int $perPage = 20): LengthAwarePaginator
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
}
