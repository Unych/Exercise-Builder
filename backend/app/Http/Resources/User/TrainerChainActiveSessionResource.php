<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerChainActiveSessionResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'session' => $this['session']
                ? new TrainerChainSessionResource($this['session'])
                : null,

            'current_item' => $this['current_item']
                ? new TrainerChainSessionItemResource($this['current_item'])
                : null,
        ];
    }
}
