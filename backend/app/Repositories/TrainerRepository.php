<?php

namespace App\Repositories;

use App\Models\Trainer;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

class TrainerRepository
{
    public function paginateForAdmin(array $filters, int $perPage)
    {
        $query = Trainer::query();

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['active'])) {
            $query->where('is_active', (bool) $filters['active']);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    public function paginateActive(array $filters, int $perPage, int $userId)
    {
        $query = Trainer::where('is_active', true);

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        $items = $query->orderBy('name')->paginate($perPage);
        $this->loadCompletionForUser($items->getCollection(), $userId);

        return $items;
    }

    public function loadCompletionForUser(Collection $trainers, int $userId): void
    {
        try {
            $trainers->loadExists([
                'sessionItems as is_completed' => static fn ($query) => $query
                    ->where('is_completed', true)
                    ->whereHas('session', static fn ($query) => $query->where('user_id', $userId)),
            ]);
        } catch (Throwable $e) {
            $trainers->each(fn (Trainer $trainer) => $trainer->setAttribute('is_completed', false));
        }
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

    public function save(Trainer $trainer): void
    {
        $trainer->save();
    }
}
