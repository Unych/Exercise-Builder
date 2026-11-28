<?php

namespace App\Services\User;

use App\Models\Trainer;

class TrainerService
{
    public function ensureActive(Trainer $trainer): Trainer
    {
        if (! $trainer->is_active) {
            abort(404, 'Trainer is not available');
        }

        return $trainer;
    }
}
