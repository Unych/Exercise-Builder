<?php

namespace Database\Seeders;

use App\Models\GradeRange;
use App\Models\Recommendation;
use App\Models\Trainer;
use App\Models\TrainerChain;
use Illuminate\Database\Seeder;

class TrainerChainSeeder extends Seeder
{
    public function run(): void
    {
        $grade1 = GradeRange::where('label', '1-4 класс')->firstOrFail()->id;
        $grade2 = GradeRange::where('label', '5-9 класс')->firstOrFail()->id;
        $grade3 = GradeRange::where('label', '10-11 класс')->firstOrFail()->id;
        $trainers = Trainer::pluck('id')->values()->toArray();
        $recommendations = Recommendation::pluck('id')->values()->toArray();

        $buildRecommendationMap = static function (array $ids): array {
            $ids = array_values($ids);

            $pool = array_merge($ids, $ids, $ids);

            return [
                '1' => array_slice($pool, 0, 2),
                '2' => array_slice($pool, 2, 2),
                '3' => array_slice($pool, 4, 2),
            ];
        };

        $chains = [
            [
                'name' => 'Логика и внимание (базовый)',
                'trainers' => [$trainers[0], $trainers[1]],
                'grade_range_id' => $grade1,
                'is_active' => true,
                'recommendation_ids' => $buildRecommendationMap($recommendations),
            ],
            [
                'name' => 'Развитие мышления (расширенный)',
                'trainers' => [$trainers[1], $trainers[2]],
                'grade_range_id' => $grade2,
                'is_active' => true,
                'recommendation_ids' => $buildRecommendationMap(array_reverse($recommendations)),
            ],
            [
                'name' => 'Подготовка к экзаменам',
                'trainers' => [$trainers[0], $trainers[2]],
                'grade_range_id' => $grade3,
                'is_active' => false,
                'recommendation_ids' => $buildRecommendationMap($recommendations),
            ],
        ];

        foreach ($chains as $chain) {
            if (! TrainerChain::where('name', $chain['name'])->exists()) {
                TrainerChain::factory()->create($chain);
            }
        }
    }
}
