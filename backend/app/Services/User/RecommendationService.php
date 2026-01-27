<?php

namespace App\Services\User;

use App\Models\Recommendation;

class RecommendationService
{
    public function find(int $id): Recommendation
    {
        return Recommendation::findOrFail($id);
    }
}
