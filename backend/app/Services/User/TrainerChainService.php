<?php

namespace App\Services\User;

use App\Models\TrainerChain;
use App\Repositories\TrainerChainSessionRepository;
use Illuminate\Support\Collection;

class TrainerChainService
{
    public function __construct(
        private readonly TrainerChainSessionRepository $trainerChainSessionRepository,
    ) {}

    public function resolveUserData(TrainerChain $chain, int $userId): array
    {
        $recommendationMap = $chain->recommendation_ids;

        if (empty($recommendationMap) || ! is_array($recommendationMap)) {
            return [
                'completed_count' => 0,
                'recommendation_ids' => [],
            ];
        }

        $completedCount = $this->trainerChainSessionRepository->countFinishedSessions($chain->id, $userId);

        $blockIndex = ($completedCount % 3) + 1;
        $blockKey = (string) $blockIndex;

        $recommendations = $recommendationMap[$blockKey] ?? [];

        return [
            'completed_count' => $completedCount,
            'recommendation_ids' => array_values($recommendations),
        ];
    }

    public function resolveUserDataForCollection(Collection $chains, int $userId): array
    {
        if ($chains->isEmpty()) {
            return [];
        }

        $chainIds = $chains->pluck('id')->all();

        $completedCounts = $this->trainerChainSessionRepository->countFinishedSessionsByChain($chainIds, $userId);

        $result = [];

        foreach ($chains as $chain) {
            $recommendationMap = $chain->recommendation_ids;

            if (empty($recommendationMap) || ! is_array($recommendationMap)) {
                $result[$chain->id] = [
                    'completed_count' => 0,
                    'recommendation_ids' => [],
                ];

                continue;
            }

            $completedCount = (int) ($completedCounts[$chain->id] ?? 0);

            $blockIndex = ($completedCount % 3) + 1;
            $blockKey = (string) $blockIndex;

            $recommendations = $recommendationMap[$blockKey] ?? [];

            $result[$chain->id] = [
                'completed_count' => $completedCount,
                'recommendation_ids' => array_values($recommendations),
            ];
        }

        return $result;
    }
}
