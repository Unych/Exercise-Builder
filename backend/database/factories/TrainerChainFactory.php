<?php

namespace Database\Factories;

use App\Models\GradeRange;
use App\Models\TrainerChain;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainerChain> */
class TrainerChainFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->sentence(3), 'trainers' => [], 'grade_range_id' => GradeRange::factory(), 'is_active' => true, 'recommendation_ids' => ['1' => [], '2' => [], '3' => []]];
    }
}
