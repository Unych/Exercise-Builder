<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "TrainerChainSession",
    description: "Trainer chain session"
)]
class TrainerChainSessionSchema
{
    #[OA\Property(example: 1)]
    public int $id;

    #[OA\Property(example: 10)]
    public int $user_id;

    #[OA\Property(example: 3)]
    public int $trainer_chain_id;

    #[OA\Property(example: "52a99624-a06e-4f86-8b88-708c45a3fe9c")]
    public string $session_token;

    #[OA\Property(example: "2025-12-14 14:13:57")]
    public string $started_at;

    #[OA\Property(example: "2025-12-14 14:23:57", nullable: true)]
    public ?string $finished_at;

    #[OA\Property(example: 7)]
    public int $total_correct;

    #[OA\Property(example: 10)]
    public int $total_questions;

    #[OA\Property(example: 180)]
    public int $total_time;

    #[OA\Property(example: true)]
    public bool $status;
}
