<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'type'        => $this->type,
            'category'    => $this->category,
            'instructions'=> $this->instructions,
            'is_active'   => $this->is_active,

            'icon'        => $this->icon,
            'image'       => $this->image,
            'video'       => $this->video,
            'audio'       => $this->audio,
            'timer'       => $this->timer,

            'mechanic_config' => $this->mechanic_config,
            'created_at'      => $this->created_at,
        ];
    }
}
