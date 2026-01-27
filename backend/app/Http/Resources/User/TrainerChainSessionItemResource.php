<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerChainSessionItemResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'               => $this->id,
            'chain_session_id' => $this->chain_session_id,
            'trainer_id'       => $this->trainer_id,

            'started_at'       => $this->started_at?->toISOString(),
            'finished_at'      => $this->finished_at?->toISOString(),

            'correct_answers'  => $this->correct_answers,
            'total_answers'    => $this->total_answers,
            'time_spent'       => $this->time_spent,

            'is_completed'     => $this->is_completed,
        ];
    }
}
