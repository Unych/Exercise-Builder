<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerChainResultItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'trainer_id'       => $this->trainer->id,
            'trainer_name'     => $this->trainer->name,
            'trainer_type'     => $this->trainer->type,
            'trainer_category' => $this->trainer->category,
            'trainer_icon'     => $this->trainer->icon,

            'correct_answers'  => $this->correct_answers,
            'total_answers'    => $this->total_answers,
            'time_spent'       => $this->time_spent,
        ];
    }
}
