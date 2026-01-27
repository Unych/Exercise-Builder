<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "Trainer",
    description: "Trainer model schema",
    properties: [
        new OA\Property(property: "id", type: "integer"),
        new OA\Property(property: "name", type: "string"),
        new OA\Property(property: "description", type: "string", nullable: true),
        new OA\Property(property: "type", type: "string"),
        new OA\Property(property: "category", type: "string"),
        new OA\Property(property: "image", type: "string", nullable: true),
        new OA\Property(property: "video", type: "string", nullable: true),
        new OA\Property(property: "audio", type: "string", nullable: true),
        new OA\Property(property: "instructions", type: "string", nullable: true),
        new OA\Property(
            property: "mechanic_config",
            nullable: true,
            oneOf: [
                new OA\Schema(ref: "#/components/schemas/SingleChoiceMechanicConfig"),
                new OA\Schema(ref: "#/components/schemas/DropdownMechanicConfig"),
                new OA\Schema(ref: "#/components/schemas/NumericMechanicConfig"),
                new OA\Schema(ref: "#/components/schemas/PictureChoiceMechanicConfig"),
                new OA\Schema(ref: "#/components/schemas/QuizMechanicConfig"),
            ]
        ),

        new OA\Property(property: "timer", type: "boolean"),
    ]
)]
class TrainerSchema {}
