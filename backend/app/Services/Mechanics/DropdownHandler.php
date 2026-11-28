<?php

namespace App\Services\Mechanics;

use App\Exceptions\MechanicException;
use App\Models\Trainer;

final class DropdownHandler
{
    public function handle(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (! isset($config['parsed_blocks']) || ! is_array($config['parsed_blocks'])) {
            throw new MechanicException('Dropdown mechanic: invalid mechanic_config.');
        }

        if (! isset($data['answers']) || ! is_array($data['answers'])) {
            throw new MechanicException("Dropdown mechanic: 'answers' must be an object.");
        }

        $blocks = $config['parsed_blocks'];
        $answers = $data['answers'];

        $total = 0;
        $correctCount = 0;
        $correctValues = [];

        foreach ($blocks as $block) {

            if (! isset($block['correct'])) {
                continue;
            }

            $total++;

            $correct = $block['correct'];
            $options = $block['options'] ?? [];

            if (! is_string($correct) || empty($options)) {
                throw new MechanicException('Dropdown mechanic: invalid block structure.');
            }

            $correctValues[] = $correct;

            if (! array_key_exists($correct, $answers)) {
                continue;
            }

            $userAnswer = $answers[$correct];

            if (! in_array($userAnswer, $options, true)) {
                continue;
            }

            if ($userAnswer === $correct) {
                $correctCount++;
            }
        }

        return [
            'correct_count' => $correctCount,
            'total' => $total,
            'is_passed' => ($total > 0 && $correctCount === $total),
            'feedback' => implode('; ', $correctValues),
        ];
    }
}
