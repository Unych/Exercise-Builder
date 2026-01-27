<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UserTrainerChain",
    description: "User-facing trainer chain schema",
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
            items: new OA\Items(type: "integer"),
            description: "List of trainer IDs included in the chain"
        ),

        new OA\Property(
            property: "trainers_detail",
            type: "array",
            description: "Detailed trainer information with completion status",
            items: new OA\Items(ref: "#/components/schemas/TrainerDetailInChain")
        ),

        new OA\Property(
            property: "recommendation_ids",
            type: "array",
            items: new OA\Items(type: "integer"),
            nullable: true,
            description: <<<TEXT
List of recommendation IDs for the current user attempt.

Internally, recommendations are stored in 3 blocks grouped by attempt number:
- block "1" — first completion
- block "2" — second completion
- block "3" — third completion

Example internal structure:
{
  "1": [1, 2, 3, 9],
  "2": [4, 5, 10],
  "3": [6, 7]
}

API returns **only one block** corresponding to the current completed_count.
TEXT
        ),

        new OA\Property(
            property: "completed_count",
            type: "integer",
            description: <<<TEXT
How many times the user has completed this trainer chain.

Value meaning:
- 0 → not completed yet (block "1" is returned)
- 1 → completed once (block "2" is returned)
- 2 → completed twice (block "3" is returned)
- 3 → completed three times (cycle may repeat, but UI should block further attempts)
TEXT
        ),

        new OA\Property(
            property: "grade_range",
            type: "string",
            nullable: true,
            description: "Grade range label (e.g. 1–4 class)"
        ),

        new OA\Property(
            property: "is_active",
            type: "boolean",
            nullable: true,
            description: "Whether the chain is currently active"
        ),
    ]
)]
class UserTrainerChain {}
