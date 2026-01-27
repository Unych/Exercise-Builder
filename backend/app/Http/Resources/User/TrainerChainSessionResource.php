<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerChainSessionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'              => $this->id,
            'session_token'   => $this->session_token,
            'trainer_chain_id'=> $this->trainer_chain_id,
            'user_id'         => $this->user_id,
            'started_at'      => $this->started_at?->toISOString(),
            'finished_at'     => $this->finished_at?->toISOString(),
            'status'          => $this->status,
            'total_correct'   => $this->total_correct,
            'total_questions' => $this->total_questions,
            'total_time'      => $this->total_time,
        ];
    }
}
