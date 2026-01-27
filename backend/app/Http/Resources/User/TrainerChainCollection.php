<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\ResourceCollection;

class TrainerChainCollection extends ResourceCollection
{
    protected array $userDataMap = [];

    public function additional($data)
    {
        if (isset($data['user_data_map']) && is_array($data['user_data_map'])) {
            $this->userDataMap = $data['user_data_map'];
        }

        return parent::additional($data);
    }

    public function toArray($request)
    {
        return [
            'data' => $this->collection->map(function ($chain) {
                return (new TrainerChainResource($chain))
                    ->withUserData($this->userDataMap[$chain->id] ?? []);
            }),
            'pagination' => [
                'page'      => $this->currentPage(),
                'per_page'  => $this->perPage(),
                'total'     => $this->total(),
                'last_page' => $this->lastPage(),
            ],
        ];
    }
}
