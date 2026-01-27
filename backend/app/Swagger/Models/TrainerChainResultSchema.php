<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "TrainerChainResult",
    description: "Finished trainer chain result",
    type: "object",
    required: ["chain", "trainers"],
    properties: [

        new OA\Property(
            property: "chain",
            type: "object",
            required: [
                "finished_at",
                "total_time",
                "total_correct",
                "total_questions"
            ],
            properties: [
                new OA\Property(
                    property: "finished_at",
                    type: "string",
                    format: "date-time",
                    description: "Chain finish datetime"
                ),
                new OA\Property(
                    property: "total_time",
                    type: "integer",
                    description: "Total time spent (seconds)",
                    example: 87
                ),
                new OA\Property(
                    property: "total_correct",
                    type: "integer",
                    description: "Total correct answers",
                    example: 4
                ),
                new OA\Property(
                    property: "total_questions",
                    type: "integer",
                    description: "Total questions count",
                    example: 10
                ),
            ]
        ),

        new OA\Property(
            property: "trainers",
            type: "array",
            description: "Results for each trainer in chain",
            items: new OA\Items(ref: "#/components/schemas/TrainerChainResultItem")
        ),
    ]
)]
class TrainerChainResultSchema {}
