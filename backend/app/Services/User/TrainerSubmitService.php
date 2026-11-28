<?php

namespace App\Services\User;

use App\Enums\TrainerType;
use App\Exceptions\MechanicException;
use App\Models\Trainer;
use App\Services\Mechanics\DropdownHandler;
use App\Services\Mechanics\NumericHandler;
use App\Services\Mechanics\PictureChoiceHandler;
use App\Services\Mechanics\QuizHandler;
use App\Services\Mechanics\SingleChoiceHandler;

class TrainerSubmitService
{
    public function submit(Trainer $trainer, array $data): array
    {
        $handler = match ($trainer->type) {
            TrainerType::SingleChoice->value => new SingleChoiceHandler,
            TrainerType::Dropdown->value => new DropdownHandler,
            TrainerType::Quiz->value => new QuizHandler,
            TrainerType::Numeric->value => new NumericHandler,
            TrainerType::PictureChoice->value => new PictureChoiceHandler,

            default => throw new MechanicException('Unsupported trainer mechanic.'),
        };

        return $handler->handle($trainer, $data);
    }
}
