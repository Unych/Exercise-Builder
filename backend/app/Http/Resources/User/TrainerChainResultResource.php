<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Resources\Json\JsonResource;

class TrainerChainResultResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'data' => [
                'chain' => [
                    'finished_at'     => $this['session']->finished_at,
                    'total_time'      => $this['session']->total_time,
                    'total_correct'   => $this['session']->total_correct,
                    'total_questions' => $this['session']->total_questions,
                ],
                'trainers' => TrainerChainResultItemResource::collection(
                    $this['items']
                ),
            ],
        ];
    }
}
