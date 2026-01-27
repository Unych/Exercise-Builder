<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UserTrainerStatisticsItem",
    description: "Completed trainer statistics item for user",
    type: "object",
    required: [
        "id",
        "name",
        "type",
        "category",
        "finished_at",
        "time_spent",
        "total_correct",
        "total_questions",
    ],
    properties: [

        new OA\Property(
            property: "id",
            type: "integer",
            example: 1
        ),

        new OA\Property(
            property: "name",
            type: "string",
            example: "Скорость чтения"
        ),

        new OA\Property(
            property: "description",
            type: "string",
            nullable: true,
            example: "Тренировка на развитие скорости чтения"
        ),

        new OA\Property(
            property: "type",
            type: "string",
            example: "single_choice"
        ),

        new OA\Property(
            property: "category",
            type: "string",
            example: "diagnostic"
        ),

        new OA\Property(
            property: "finished_at",
            type: "string",
            format: "date-time",
            example: "2025-11-01 12:34:56"
        ),

        new OA\Property(
            property: "time_spent",
            type: "integer",
            description: "Time spent in seconds",
            example: 199
        ),

        new OA\Property(
            property: "total_correct",
            type: "integer",
            example: 2
        ),

        new OA\Property(
            property: "total_questions",
            type: "integer",
            example: 3
        ),
    ]
)]
class UserTrainerStatisticsSchema {}
