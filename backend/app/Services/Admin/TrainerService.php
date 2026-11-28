<?php

namespace App\Services\Admin;

use App\Models\Trainer;
use App\Repositories\TrainerChainSessionRepository;
use App\Repositories\TrainerRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class TrainerService
{
    public function __construct(
        private readonly TrainerRepository $trainerRepository,
        private readonly TrainerChainSessionRepository $trainerChainSessionRepository,
    ) {}

    public function statistics(Trainer $trainer): Collection
    {
        return $this->trainerChainSessionRepository->trainerStatistics($trainer->id)
            ->map(fn ($row) => [
                'user_id' => (int) $row->user_id,
                'user_name' => $row->user_name ?? 'Неизвестный пользователь',
                'sessions_count' => (int) $row->sessions_count,
                'best_score' => (int) $row->best_score,
                'average_score' => round((float) $row->average_score, 2),
                'last_session_date' => $row->last_session_date,
            ]);
    }

    public function deleteIfUnused(Trainer $trainer): bool
    {
        if ($this->trainerChainSessionRepository->hasTrainerItems($trainer->id)) {
            return false;
        }
        if ($trainer->image && Storage::disk('public')->exists($trainer->image)) {
            Storage::disk('public')->delete($trainer->image);
        }
        $this->trainerRepository->delete($trainer);

        return true;
    }

    public function toggleStatus(Trainer $trainer): void
    {
        $trainer->is_active = ! $trainer->is_active;
        $this->trainerRepository->save($trainer);
    }
}
