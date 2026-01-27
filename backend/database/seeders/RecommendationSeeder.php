<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Recommendation;

class RecommendationSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'text'  => 'Делайте задания постепенно, не торопясь.',
                'image' => null,
            ],
            [
                'text'  => 'Перед началом тренировки сделайте короткую разминку для ума.',
                'image' => null,
            ],
            [
                'text'  => 'Если задание кажется сложным — сделайте паузу и вернитесь позже.',
                'image' => null,
            ],
            [
                'text'  => 'Повторяйте тренировки ежедневно для лучшего результата.',
                'image' => null,
            ],
            [
                'text'  => 'Следите за временем и не пытайтесь выполнить всё сразу.',
                'image' => null,
            ],
        ];

        foreach ($items as $item) {
            Recommendation::create($item);
        }
    }
}
