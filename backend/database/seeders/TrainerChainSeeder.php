<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TrainerChain;
use App\Models\Trainer;
use App\Models\GradeRange;
use App\Models\Recommendation;

class TrainerChainSeeder extends Seeder
{
    public function run(): void
    {
        // --- Grade ranges ---
        $grade1 = GradeRange::where('label', '1-4 класс')->value('id');
        $grade2 = GradeRange::where('label', '5-9 класс')->value('id');
        $grade3 = GradeRange::where('label', '10-11 класс')->value('id');

        if (!$grade1 || !$grade2 || !$grade3) {
            $this->command->warn('GradeRangesSeeder must be run before TrainerChainSeeder.');
            return;
        }

        // --- Trainers ---
        $trainers = Trainer::pluck('id')->values()->toArray();

        if (count($trainers) < 3) {
            $this->command->warn('Need at least 3 trainers to seed TrainerChain.');
            return;
        }

        // --- Recommendations ---
        $recommendations = Recommendation::pluck('id')->values()->toArray();

        if (empty($recommendations)) {
            $this->command->warn('RecommendationSeeder must be run before TrainerChainSeeder.');
            return;
        }

        $buildRecommendationMap = static function (array $ids): array {
            $ids = array_values($ids);

            $pool = array_merge($ids, $ids, $ids);

            return [
                '1' => array_slice($pool, 0, 2),
                '2' => array_slice($pool, 2, 2),
                '3' => array_slice($pool, 4, 2),
            ];
        };

        TrainerChain::create([
            'name'               => 'Логика и внимание (базовый)',
            'trainers'           => [$trainers[0], $trainers[1]],
            'grade_range_id'     => $grade1,
            'is_active'          => true,
            'recommendation_ids' => $buildRecommendationMap($recommendations),
        ]);

        TrainerChain::create([
            'name'               => 'Развитие мышления (расширенный)',
            'trainers'           => [$trainers[1], $trainers[2]],
            'grade_range_id'     => $grade2,
            'is_active'          => true,
            'recommendation_ids' => $buildRecommendationMap(array_reverse($recommendations)),
        ]);

        TrainerChain::create([
            'name'               => 'Подготовка к экзаменам',
            'trainers'           => [$trainers[0], $trainers[2]],
            'grade_range_id'     => $grade3,
            'is_active'          => false,
            'recommendation_ids' => $buildRecommendationMap($recommendations),
        ]);
    }
}
