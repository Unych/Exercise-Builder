<?php

namespace App\Repositories;

use App\Models\Recommendation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RecommendationRepository
{
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return Recommendation::paginate($perPage);
    }

    public function findOrFail(int $id): Recommendation
    {
        return Recommendation::findOrFail($id);
    }

    public function create(array $data): Recommendation
    {
        return Recommendation::create($data);
    }

    public function update(Recommendation $recommendation, array $data): Recommendation
    {
        $recommendation->update($data);

        return $recommendation;
    }

    public function delete(Recommendation $recommendation): void
    {
        $recommendation->delete();
    }
}
