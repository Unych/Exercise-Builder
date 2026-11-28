<?php

namespace App\Services\Mechanics;

use App\Exceptions\MechanicException;
use App\Models\Trainer;

final class QuizHandler
{
    public function handle(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (! isset($config['parsed_blocks']) || ! is_array($config['parsed_blocks'])) {
            throw new MechanicException('Quiz mechanic: invalid mechanic_config.');
        }

        if (! isset($data['answers']) || ! is_array($data['answers'])) {
            throw new MechanicException("Quiz mechanic: 'answers' must be an object.");
        }

        $blocks = $config['parsed_blocks'];

        $question = collect($blocks)->firstWhere('correct');

        if (! $question) {
            throw new MechanicException('Quiz mechanic: no question found.');
        }

        $correct = $question['correct'];
        $options = $question['options'] ?? [];

        if (empty($options)) {
            throw new MechanicException('Quiz mechanic: options list missing.');
        }

        if (! array_key_exists($correct, $data['answers'])) {
            return [
                'correct_count' => 0,
                'total' => 1,
                'is_passed' => false,
                'feedback' => $correct,
            ];
        }

        $userAnswer = $data['answers'][$correct];

        if (! in_array($userAnswer, $options, true)) {
            return [
                'correct_count' => 0,
                'total' => 1,
                'is_passed' => false,
                'feedback' => $correct,
            ];
        }

        $isCorrect = $userAnswer === $correct;

        return [
            'correct_count' => $isCorrect ? 1 : 0,
            'total' => 1,
            'is_passed' => $isCorrect,
            'feedback' => $correct,
        ];
    }
}
