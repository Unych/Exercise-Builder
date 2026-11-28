<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository
{
    public function paginate($perPage, $search, $status, $role): LengthAwarePaginator
    {
        $query = User::query();

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status !== 'all') {
            if ($status === 'active') {
                $query->where('is_active', true)
                    ->where('is_blocked', false);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($status === 'blocked') {
                $query->where('is_blocked', true);
            }
        }

        if ($role !== 'all') {
            $query->where('role', $role);
        }

        $query->orderBy('role', 'asc');
        $query->orderBy('id', 'asc');

        return $query->paginate($perPage);
    }

    public function findOrFail($id): User
    {
        return User::findOrFail($id);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    public function save(User $user): void
    {
        $user->save();
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function blockMany(array $ids, array $data): int
    {
        return User::whereIn('id', $ids)->update($data);
    }

    public function revokeAllAccessTokens(User $user): void
    {
        $user->tokens()->delete();
    }
}
