<?php

namespace App\Services\Mechanics;

use App\Exceptions\MechanicException;
use App\Models\Trainer;

final class SingleChoiceHandler
{
    public function handle(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (! isset($config['options']) || ! is_array($config['options'])) {
            throw new MechanicException("Single choice mechanic: 'options' block missing or invalid.");
        }

        if (
            ! isset($config['feedback']['correct']) ||
            ! isset($config['feedback']['incorrect'])
        ) {
            throw new MechanicException('Single choice mechanic: feedback block missing.');
        }

        $options = collect($config['options']);

        $correctOptions = $options->where('is_correct', true);

        if ($correctOptions->count() === 0) {
            throw new MechanicException('Single choice mechanic: no correct option provided.');
        }

        if ($correctOptions->count() > 1) {
            throw new MechanicException('Single choice mechanic: multiple correct answers are not allowed.');
        }

        $correctLabel = $correctOptions->first()['label'] ?? null;

        if (! $correctLabel) {
            throw new MechanicException('Single choice mechanic: correct option missing label.');
        }

        if (! isset($data['selected_option']) || ! is_string($data['selected_option'])) {
            throw new MechanicException("Single choice mechanic: 'selected_option' must be provided.");
        }

        $normalize = fn (string $v) => trim(mb_strtolower($v));

        $userAnswer = $normalize($data['selected_option']);

        $exists = $options->contains(fn ($opt) => isset($opt['label']) &&
            $normalize($opt['label']) === $userAnswer
        );

        if (! $exists) {
            throw new MechanicException('Single choice mechanic: selected option is not valid.');
        }

        $isCorrect = $normalize($correctLabel) === $userAnswer;

        return [
            'is_correct' => $isCorrect,
            'correct_option' => $correctLabel,
            'feedback' => $config['feedback'][$isCorrect ? 'correct' : 'incorrect'],
        ];
    }
}
