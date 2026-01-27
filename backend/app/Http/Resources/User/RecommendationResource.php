<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class RecommendationResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'    => $this->id,
            'text'  => $this->text,
            'image' => $this->image,
        ];
    }
}
