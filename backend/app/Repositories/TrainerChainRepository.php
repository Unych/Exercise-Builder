<?php

namespace App\Repositories;

use App\Models\TrainerChain;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TrainerChainRepository
{
    public function paginateForAdmin(int $perPage = 20): LengthAwarePaginator
    {
        return TrainerChain::with('gradeRange')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function paginateActive(?int $grade, int $perPage): LengthAwarePaginator
    {
        return TrainerChain::query()
            ->with('gradeRange')
            ->where('is_active', true)
            ->when(
                $grade !== null,
                fn ($query) => $query->where('grade_range_id', $grade)
            )
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findForAdminOrFail(int $id): TrainerChain
    {
        return TrainerChain::with('gradeRange')->findOrFail($id);
    }

    public function findActiveOrFail(int $id): TrainerChain
    {
        return TrainerChain::query()
            ->with('gradeRange')
            ->where('is_active', true)
            ->findOrFail($id);
    }

    public function create(array $data): TrainerChain
    {
        return TrainerChain::create($data)->load('gradeRange');
    }

    public function update(TrainerChain $chain, array $data): TrainerChain
    {
        $chain->update($data);

        return $chain->load('gradeRange');
    }

    public function delete(TrainerChain $chain): void
    {
        $chain->delete();
    }
}
