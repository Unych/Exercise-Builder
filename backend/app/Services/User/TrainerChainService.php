<?php

namespace App\Services\User;

use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TrainerChainService
{
    public function list(?int $grade, int $limit): LengthAwarePaginator
    {
        return TrainerChain::query()
            ->where('is_active', true)
            ->when(
                $grade !== null,
                fn ($query) => $query->where('grade_range_id', $grade)
            )
            ->orderByDesc('id')
            ->paginate($limit);
    }

    public function find(int $id): TrainerChain
    {
        return TrainerChain::query()
            ->where('is_active', true)
            ->findOrFail($id);
    }

    public function resolveUserData(TrainerChain $chain, int $userId): array {
        $recommendationMap = $chain->recommendation_ids;

        if (empty($recommendationMap) || !is_array($recommendationMap)) {
            return [
                'completed_count'    => 0,
                'recommendation_ids' => [],
            ];
        }

        $completedCount = TrainerChainSession::query()
            ->where('trainer_chain_id', $chain->id)
            ->where('user_id', $userId)
            ->whereNotNull('finished_at')
            ->count();

        $blockIndex = ($completedCount % 3) + 1;
        $blockKey   = (string) $blockIndex;

        $recommendations = $recommendationMap[$blockKey] ?? [];

        return [
            'completed_count'    => $completedCount,
            'recommendation_ids' => array_values($recommendations),
        ];
    }

    public function resolveUserDataForCollection(Collection $chains, int $userId): array {
        if ($chains->isEmpty()) {
            return [];
        }

        $chainIds = $chains->pluck('id')->all();

        $completedCounts = TrainerChainSession::query()
            ->selectRaw('trainer_chain_id, COUNT(*) as completed_count')
            ->whereIn('trainer_chain_id', $chainIds)
            ->where('user_id', $userId)
            ->whereNotNull('finished_at')
            ->groupBy('trainer_chain_id')
            ->pluck('completed_count', 'trainer_chain_id');

        $result = [];

        foreach ($chains as $chain) {
            $recommendationMap = $chain->recommendation_ids;

            if (empty($recommendationMap) || !is_array($recommendationMap)) {
                $result[$chain->id] = [
                    'completed_count'    => 0,
                    'recommendation_ids' => [],
                ];
                continue;
            }

            $completedCount = (int) ($completedCounts[$chain->id] ?? 0);

            $blockIndex = ($completedCount % 3) + 1;
            $blockKey   = (string) $blockIndex;

            $recommendations = $recommendationMap[$blockKey] ?? [];

            $result[$chain->id] = [
                'completed_count'    => $completedCount,
                'recommendation_ids' => array_values($recommendations),
            ];
        }

        return $result;
    }
}
