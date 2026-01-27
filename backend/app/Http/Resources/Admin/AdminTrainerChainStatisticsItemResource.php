<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class AdminTrainerChainStatisticsItemResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'chain_id'     => $this->trainer_chain_id,
            'finished_at'  => $this->finished_at?->toDateString(),
            'student_name' => $this->user?->name,
            'chain_name'   => $this->chain?->name,
            'grade_range'  => $this->chain?->gradeRange?->label,
            'total_time'   => $this->total_time,
            'trainers'     => AdminTrainerStatisticsTrainerResource::collection($this->items),
        ];
    }
}
