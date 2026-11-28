<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\ResourceCollection;

class TrainerChainCollection extends ResourceCollection
{
    protected array $userDataMap = [];

    public function withUserDataMap(array $userDataMap): static
    {
        $this->userDataMap = $userDataMap;

        return $this;
    }

    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($chain) {
                return (new TrainerChainResource($chain))
                    ->withUserData($this->userDataMap[$chain->id] ?? []);
            }),
            'pagination' => [
                'page' => $this->currentPage(),
                'per_page' => $this->perPage(),
                'total' => $this->total(),
                'last_page' => $this->lastPage(),
            ],
        ];
    }
}
