<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerChainResource extends JsonResource
{
    protected array $userData = [];

    public function withUserData(array $userData): self
    {
        $this->userData = $userData;
        return $this;
    }

    public function toArray($request)
    {
        return [
            'id'   => $this->id,
            'name' => $this->name,

            'trainers' => $this->trainers,

            'recommendation_ids' => $this->userData['recommendation_ids'] ?? [],
            'completed_count'    => $this->userData['completed_count'] ?? 0,

            'grade_range' => $this->grade_range_label,
        ];
    }
}
