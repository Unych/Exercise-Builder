<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class UserTrainerStatisticsResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'              => $this->trainer->id,
            'name'            => $this->trainer->name,
            'description'     => $this->trainer->description,
            'type'            => $this->trainer->type,
            'category'        => $this->trainer->category,
            'finished_at'     => $this->finished_at?->toDateTimeString(),
            'time_spent'      => $this->time_spent,
            'total_correct'   => $this->correct_answers,
            'total_questions' => $this->total_answers,
        ];
    }
}
