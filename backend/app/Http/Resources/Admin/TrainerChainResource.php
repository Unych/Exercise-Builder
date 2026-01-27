<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerChainResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'trainers'           => $this->trainers,
            'recommendation_ids' => $this->recommendation_ids,
            'grade_range'        => $this->grade_range_label,
            'is_active'          => $this->is_active,
            'created_at'         => $this->created_at,
        ];
    }
}
