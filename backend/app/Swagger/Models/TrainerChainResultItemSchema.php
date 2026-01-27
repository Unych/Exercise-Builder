<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "TrainerChainResultItem",
    description: "Trainer result inside chain",
    type: "object",
    required: [
        "trainer_id",
        "trainer_name",
        "trainer_type",
        "trainer_category",
        "correct_answers",
        "total_answers",
        "time_spent"
    ],
    properties: [

        new OA\Property(
            property: "trainer_id",
            type: "integer",
            example: 1
        ),

        new OA\Property(
            property: "trainer_name",
            type: "string",
            example: "Скорость чтения"
        ),

        new OA\Property(
            property: "trainer_type",
            type: "string",
            example: "single_choice"
        ),

        new OA\Property(
            property: "trainer_category",
            type: "string",
            example: "reading"
        ),

        new OA\Property(
            property: "trainer_icon",
            type: "string",
            nullable: true,
            example: "book"
        ),

        new OA\Property(
            property: "correct_answers",
            type: "integer",
            example: 2
        ),

        new OA\Property(
            property: "total_answers",
            type: "integer",
            example: 3
        ),

        new OA\Property(
            property: "time_spent",
            type: "integer",
            description: "Time spent on trainer (seconds)",
            example: 35
        ),
    ]
)]
class TrainerChainResultItemSchema {}
