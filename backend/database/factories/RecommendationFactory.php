<?php

namespace Database\Factories;

use App\Models\Recommendation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Recommendation> */
class RecommendationFactory extends Factory
{
    public function definition(): array
    {
        return ['text' => fake()->sentence(), 'image' => null];
    }
}
