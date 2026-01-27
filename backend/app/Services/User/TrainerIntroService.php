<?php

namespace App\Services\User;

use App\Models\Trainer;

class TrainerIntroService
{
    public function getIntro(Trainer $trainer): Trainer
    {
        return $trainer;
    }
}
