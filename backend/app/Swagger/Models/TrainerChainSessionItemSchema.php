<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "TrainerChainSessionItem",
    description: "Trainer chain session item"
)]
class TrainerChainSessionItemSchema
{
    #[OA\Property(example: 1)]
    public int $id;

    #[OA\Property(example: 5)]
    public int $chain_session_id;

    #[OA\Property(example: 2)]
    public int $trainer_id;

    #[OA\Property(example: "2025-12-14 14:14:00")]
    public string $started_at;

    #[OA\Property(example: "2025-12-14 14:16:30", nullable: true)]
    public ?string $finished_at;

    #[OA\Property(example: 3)]
    public int $correct_answers;

    #[OA\Property(example: 5)]
    public int $total_answers;

    #[OA\Property(example: 150)]
    public int $time_spent;

    #[OA\Property(example: true)]
    public bool $is_completed;
}
