<?php

namespace Database\Seeders;

use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoSessionsSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'student@example.test')->firstOrFail();
        $chain = TrainerChain::where('name', 'Логика и внимание (базовый)')->firstOrFail();
        $token = 'a57a97ae-4f4d-4d1d-a3f8-d35c209f305b';
        if (! TrainerChainSession::where('session_token', $token)->exists()) {
            $session = TrainerChainSession::factory()->create([
                'session_token' => $token,
                'user_id' => $user->id, 'trainer_chain_id' => $chain->id,
                'started_at' => '2025-12-20 12:00:00', 'finished_at' => '2025-12-20 12:02:00',
                'status' => false, 'total_correct' => 6, 'total_questions' => 7, 'total_time' => 120,
            ]);
            foreach ($chain->trainers as $index => $trainerId) {
                TrainerChainSessionItem::factory()->create([
                    'chain_session_id' => $session->id, 'trainer_id' => $trainerId,
                    'started_at' => '2025-12-20 12:00:00', 'finished_at' => '2025-12-20 12:01:00',
                    'correct_answers' => $index === 0 ? 1 : 5,
                    'total_answers' => $index === 0 ? 1 : 6,
                    'time_spent' => 60, 'is_completed' => true,
                ]);
            }
        }
        if (! Storage::disk('public')->exists('media/demo.png')) {
            Storage::disk('public')->put('media/demo.png', base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='
            ));
        }
    }
}
