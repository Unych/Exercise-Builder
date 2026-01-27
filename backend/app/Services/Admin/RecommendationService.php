<?php

namespace App\Services\Admin;

use App\Http\Resources\Admin\RecommendationCollection;
use App\Models\Recommendation;

class RecommendationService
{
    public function list()
    {
        return new RecommendationCollection(
            Recommendation::paginate(20)
        );
    }

    public function find(int $id): Recommendation
    {
        return Recommendation::findOrFail($id);
    }

    public function create(array $data): Recommendation
    {
        return Recommendation::create($data);
    }

    public function update(Recommendation $rec, array $data): Recommendation
    {
        $rec->update($data);
        return $rec;
    }

    public function delete(Recommendation $rec): void
    {
        $rec->delete();
    }
}
