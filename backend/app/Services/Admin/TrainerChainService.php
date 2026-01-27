<?php

namespace App\Services\Admin;

use App\Models\TrainerChain;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TrainerChainService
{
    public function list(int $perPage = 20): LengthAwarePaginator
    {
        return TrainerChain::with('gradeRange')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function find(int $id): TrainerChain
    {
        return TrainerChain::with('gradeRange')->findOrFail($id);
    }

    public function create(array $data): TrainerChain
    {
        return TrainerChain::create($data);
    }

    public function update(TrainerChain $chain, array $data): TrainerChain
    {
        $chain->update($data);
        return $chain;
    }

    public function delete(TrainerChain $chain): void
    {
        $chain->delete();
    }
}
