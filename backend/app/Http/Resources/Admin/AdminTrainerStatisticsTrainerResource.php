<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class AdminTrainerStatisticsTrainerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'trainer_id'       => $this->trainer_id,
            'trainer_name'     => $this->trainer?->name,
            'trainer_type'     => $this->trainer?->type,
            'trainer_category' => $this->trainer?->category,
            'total_correct'    => $this->correct_answers,
            'total_questions'  => $this->total_answers,
            'time_spent'       => $this->time_spent,
        ];
    }
}
