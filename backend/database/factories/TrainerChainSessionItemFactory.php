<?php

namespace Database\Factories;

use App\Models\Trainer;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainerChainSessionItem> */
class TrainerChainSessionItemFactory extends Factory
{
    public function definition(): array
    {
        return ['chain_session_id' => TrainerChainSession::factory(), 'trainer_id' => Trainer::factory(), 'started_at' => now(), 'is_completed' => false, 'correct_answers' => 0, 'total_answers' => 0, 'time_spent' => 0];
    }
}
