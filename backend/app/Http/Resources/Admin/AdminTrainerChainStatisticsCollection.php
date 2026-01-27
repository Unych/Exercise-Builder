<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\ResourceCollection;

class AdminTrainerChainStatisticsCollection extends ResourceCollection
{
    public function toArray($request): array
    {
        return [
            'data' => AdminTrainerChainStatisticsItemResource::collection($this->collection),
            'pagination' => [
                'page'      => $this->currentPage(),
                'per_page'  => $this->perPage(),
                'total'     => $this->total(),
                'last_page' => $this->lastPage(),
            ],
        ];
    }
}
