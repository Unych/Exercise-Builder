<?php

namespace Database\Factories;

use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<TrainerChainSession> */
class TrainerChainSessionFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'trainer_chain_id' => TrainerChain::factory(), 'session_token' => (string) Str::uuid(), 'started_at' => now(), 'status' => true, 'total_correct' => 0, 'total_questions' => 0, 'total_time' => 0];
    }
}
