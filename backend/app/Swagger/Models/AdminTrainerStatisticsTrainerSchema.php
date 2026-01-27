<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "AdminTrainerStatisticsTrainer",
    type: "object",
    required: [
        "trainer_id",
        "trainer_name",
        "trainer_type",
        "trainer_category",
        "total_correct",
        "total_questions",
        "time_spent",
    ],
    properties: [
        new OA\Property(property: "trainer_id", type: "integer", example: 5),
        new OA\Property(property: "trainer_name", type: "string", example: "Dropdown — Лиса"),
        new OA\Property(property: "trainer_type", type: "string", example: "dropdown"),
        new OA\Property(property: "trainer_category", type: "string", example: "logical_thinking"),
        new OA\Property(property: "total_correct", type: "integer", example: 3),
        new OA\Property(property: "total_questions", type: "integer", example: 5),
        new OA\Property(property: "time_spent", type: "integer", example: 42),
    ]
)]
class AdminTrainerStatisticsTrainerSchema {}
