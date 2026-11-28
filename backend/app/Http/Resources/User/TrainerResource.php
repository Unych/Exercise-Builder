<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'category' => $this->category,
            'image' => $this->image,
            'video' => $this->video,
            'audio' => $this->audio,
            'instructions' => $this->instructions,
            'timer' => $this->timer,
            'mechanic_config' => $this->mechanic_config,
            'is_completed' => $this->is_completed,
        ];
    }
}
