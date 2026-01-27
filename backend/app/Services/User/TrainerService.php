<?php

namespace App\Services\User;

use App\Models\Trainer;

class TrainerService
{
    public function list(array $filters, int $limit)
    {
        $query = Trainer::where('is_active', true);

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->orderBy('name')->paginate($limit);
    }


    public function find(Trainer $trainer): Trainer
    {
        if (!$trainer->is_active) {
            abort(404, 'Trainer is not available');
        }
        return $trainer;
    }
}
