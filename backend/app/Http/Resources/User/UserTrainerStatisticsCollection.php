<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\ResourceCollection;

class UserTrainerStatisticsCollection extends ResourceCollection
{
    public function toArray($request): array
    {
        return [
            'data' => UserTrainerStatisticsResource::collection($this->collection),
            'pagination' => [
                'page'      => $this->currentPage(),
                'per_page'  => $this->perPage(),
                'total'     => $this->total(),
                'last_page' => $this->lastPage(),
            ],
        ];
    }
}
