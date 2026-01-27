<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "PictureChoiceMechanicConfig",
    description: "Configuration for picture-choice mechanic",
    type: "object",
    required: ["elements"],
    properties: [

        new OA\Property(
            property: "grid_size",
            type: "array",
            nullable: true,
            description: "Optional grid size (rows, columns)",
            items: new OA\Items(type: "integer"),
            example: [10, 10]
        ),

        new OA\Property(
            property: "elements",
            type: "array",
            description: "Clickable picture elements",
            items: new OA\Items(
                type: "object",
                required: ["image", "is_correct"],
                properties: [
                    new OA\Property(property: "image", type: "string", example: "/img/bug2.png"),
                    new OA\Property(property: "is_correct", type: "boolean", example: true),
                ]
            )
        ),
    ]
)]
class PictureChoiceMechanic {}
