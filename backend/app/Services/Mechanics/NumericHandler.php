<?php

namespace App\Services\Mechanics;

use App\Exceptions\MechanicException;
use App\Models\Trainer;

final class NumericHandler
{
    public function handle(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (! isset($config['correct_answer'])) {
            throw new MechanicException("Numeric mechanic: 'correct_answer' missing.");
        }

        if (! array_key_exists('answer', $data)) {
            throw new MechanicException("Numeric mechanic: 'answer' is required.");
        }

        $userAnswer = $data['answer'];
        $correct = $config['correct_answer'];

        if (! is_numeric($userAnswer)) {
            throw new MechanicException('Numeric mechanic: answer must be a number.');
        }

        $isCorrect = ((float) $userAnswer === (float) $correct);

        return [
            'is_correct' => $isCorrect,
            'correct_answer' => $correct,
            'feedback' => (string) $correct,
        ];
    }
}
