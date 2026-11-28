<?php

namespace Database\Factories;

use App\Models\GradeRange;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GradeRange> */
class GradeRangeFactory extends Factory
{
    public function definition(): array
    {
        return ['label' => fake()->unique()->numerify('Grade ###')];
    }
}
