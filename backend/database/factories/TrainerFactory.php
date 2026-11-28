<?php

namespace Database\Factories;

use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Trainer> */
class TrainerFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->sentence(3), 'type' => 'numeric', 'category' => 'custom', 'is_active' => true, 'timer' => false, 'mechanic_config' => ['correct_answer' => 3]];
    }
}
