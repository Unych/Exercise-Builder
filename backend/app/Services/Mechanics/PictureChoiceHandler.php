<?php

namespace App\Services\Mechanics;

use App\Exceptions\MechanicException;
use App\Models\Trainer;

final class PictureChoiceHandler
{
    public function handle(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (! isset($config['elements']) || ! is_array($config['elements'])) {
            throw new MechanicException("Picture choice mechanic: 'elements' missing.");
        }

        if (! array_key_exists('selected_index', $data)) {
            throw new MechanicException("Picture choice mechanic: 'selected_index' is required.");
        }

        $index = $data['selected_index'];

        if (! is_int($index)) {
            throw new MechanicException("Picture choice mechanic: 'selected_index' must be an integer.");
        }

        $elements = $config['elements'];

        if (! array_key_exists($index, $elements)) {
            throw new MechanicException('Picture choice mechanic: element does not exist.');
        }

        $selected = $elements[$index];
        $isCorrect = ($selected['is_correct'] ?? false) === true;

        return [
            'is_correct' => $isCorrect,
        ];
    }
}
