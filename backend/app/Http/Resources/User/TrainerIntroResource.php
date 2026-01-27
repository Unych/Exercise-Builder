<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerIntroResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'image'        => $this->image,
            'video'        => $this->video,
            'audio'        => $this->audio,
            'instructions' => $this->instructions,
        ];
    }
}
