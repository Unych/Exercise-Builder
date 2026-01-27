<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "AdminTrainerChainStatisticsItem",
    type: "object",
    required: [
        "chain_id",
        "finished_at",
        "student_name",
        "chain_name",
        "grade_range",
        "total_time",
        "trainers",
    ],
    properties: [
        new OA\Property(property: "chain_id", type: "integer", example: 2),
        new OA\Property(
            property: "finished_at",
            type: "string",
            format: "date",
            example: "2025-11-01"
        ),
        new OA\Property(
            property: "student_name",
            type: "string",
            description: "Student full name",
            example: "Константинов В. В."
        ),
        new OA\Property(
            property: "chain_name",
            type: "string",
            example: "Курс диагностики 1"
        ),
        new OA\Property(
            property: "grade_range",
            type: "string",
            example: "1–4 классы"
        ),
        new OA\Property(
            property: "total_time",
            type: "integer",
            description: "Total time spent for the whole chain (seconds)",
            example: 285
        ),
        new OA\Property(
            property: "trainers",
            type: "array",
            items: new OA\Items(ref: "#/components/schemas/AdminTrainerStatisticsTrainer")
        ),
    ]
)]
class AdminTrainerChainStatisticsItemSchema {}
