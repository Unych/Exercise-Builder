<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "DropdownMechanicConfig",
    description: "Configuration for Dropdown mechanic",
    type: "object",
    required: ["raw_text", "parsed_blocks"],
    properties: [

        new OA\Property(
            property: "raw_text",
            type: "string",
            description: "Original text with bracket markup",
            example: "Лиса — это [хитрая | глупая, медленная], живёт в [лесу | пустыне, тундре]."
        ),

        new OA\Property(
            property: "parsed_blocks",
            type: "array",
            description: "Array of parsed dropdown blocks",
            items: new OA\Items(
                type: "object",
                properties: [
                    new OA\Property(property: "text_before", type: "string", nullable: true),
                    new OA\Property(
                        property: "options",
                        type: "array",
                        items: new OA\Items(type: "string"),
                        nullable: true
                    ),
                    new OA\Property(property: "correct", type: "string", nullable: true),
                    new OA\Property(property: "text_after", type: "string", nullable: true),
                ]
            )
        ),
    ]
)]
class DropdownMechanic {}
