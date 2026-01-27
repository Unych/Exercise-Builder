<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "SingleChoiceMechanicConfig",
    description: "Configuration for single-choice mechanic",
    type: "object",
    required: ["options", "feedback"],
    properties: [
        new OA\Property(
            property: "options",
            type: "array",
            description: "List of possible answers",
            items: new OA\Items(
                type: "object",
                required: ["label", "image", "is_correct"],
                properties: [
                    new OA\Property(property: "label", type: "string"),
                    new OA\Property(property: "image", type: "string"),
                    new OA\Property(property: "is_correct", type: "boolean"),
                ]
            )
        ),
        new OA\Property(
            property: "feedback",
            type: "object",
            required: ["correct", "incorrect"],
            properties: [
                new OA\Property(property: "correct", type: "string"),
                new OA\Property(property: "incorrect", type: "string"),
            ]
        )
    ]
)]
class SingleChoiceMechanic {}
