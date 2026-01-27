<?php

namespace App\Services\Admin;

use App\Models\Trainer;
use App\Http\Resources\Admin\TrainerCollection;
use App\Http\Resources\Admin\TrainerResource;

class TrainerService
{
    public function list(array $filters, int $limit)
    {
        $query = Trainer::query();

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['active'])) {
            $query->where('is_active', (bool)$filters['active']);
        }

        return new TrainerCollection(
            $query->orderBy('id', 'desc')->paginate($limit)
        );
    }

    public function find(Trainer $trainer)
    {
        return new TrainerResource($trainer);
    }

    public function create(array $data): Trainer
    {
        return Trainer::create($data);
    }

    public function update(Trainer $trainer, array $data): Trainer
    {
        $trainer->update($data);
        return $trainer;
    }

    public function delete(Trainer $trainer): void
    {
        $trainer->delete();
    }
}
