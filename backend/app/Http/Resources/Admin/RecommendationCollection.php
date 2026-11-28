<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\RecommendationResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class RecommendationCollection extends ResourceCollection
{
    public $collects = RecommendationResource::class;

    public function toArray($request)
    {
        return [
            'data' => RecommendationResource::collection($this->collection),

            'pagination' => [
                'page' => $this->currentPage(),
                'per_page' => $this->perPage(),
                'total' => $this->total(),
                'last_page' => $this->lastPage(),
            ],
        ];
    }
}
