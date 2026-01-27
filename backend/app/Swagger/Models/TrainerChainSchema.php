<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "TrainerChain",
    description: "Trainer chain schema (admin)",
    properties: [
        new OA\Property(
            property: "id",
            type: "integer"
        ),

        new OA\Property(
            property: "name",
            type: "string"
        ),

        new OA\Property(
            property: "trainers",
            type: "array",
            items: new OA\Items(type: "integer")
        ),

        new OA\Property(
            property: "recommendation_ids",
            type: "object",
            description: <<<TEXT
Recommendations grouped by attempt number.

Exactly 3 blocks must be provided:
- "1" — recommendations for the first completion
- "2" — recommendations for the second completion
- "3" — recommendations for the third completion

Example:
{
  "1": [1, 2, 3, 9],
  "2": [4, 5, 10],
  "3": [6, 7]
}
TEXT,
            properties: [
                new OA\Property(
                    property: "1",
                    type: "array",
                    items: new OA\Items(type: "integer"),
                    description: "Recommendations for first completion"
                ),
                new OA\Property(
                    property: "2",
                    type: "array",
                    items: new OA\Items(type: "integer"),
                    description: "Recommendations for second completion"
                ),
                new OA\Property(
                    property: "3",
                    type: "array",
                    items: new OA\Items(type: "integer"),
                    description: "Recommendations for third completion"
                ),
            ],
            required: ["1", "2", "3"]
        ),

        new OA\Property(
            property: "grade_range",
            type: "string",
            nullable: true
        ),

        new OA\Property(
            property: "is_active",
            type: "boolean"
        ),
    ]
)]
class TrainerChainSchema {}
