<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\ResourceCollection;

class TrainerChainCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data'       => TrainerChainResource::collection($this->collection),
            'pagination' => [
                'page'      => $this->currentPage(),
                'per_page'  => $this->perPage(),
                'total'     => $this->total(),
                'last_page' => $this->lastPage(),
            ]
        ];
    }
}
