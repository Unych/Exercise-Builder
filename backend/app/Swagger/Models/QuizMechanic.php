<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "QuizMechanicConfig",
    description: "Configuration for Quiz mechanic (1 question)",
    type: "object",
    required: ["raw_text", "parsed_blocks"],
    properties: [

        new OA\Property(
            property: "raw_text",
            type: "string",
            description: "Raw text with markup [correct | wrong1, wrong2]",
            example: "Где живут жирафы? [В Африке | В Арктике, В Европе, В Австралии]"
        ),

        new OA\Property(
            property: "parsed_blocks",
            type: "array",
            description: "Parsed quiz data",
            items: new OA\Items(
                type: "object",
                properties: [
                    new OA\Property(property: "text_before", type: "string", nullable: true),

                    new OA\Property(
                        property: "options",
                        type: "array",
                        items: new OA\Items(type: "string"),
                        example: ["В Африке", "В Арктике", "В Европе", "В Австралии"]
                    ),

                    new OA\Property(
                        property: "correct",
                        type: "string",
                        example: "В Африке"
                    ),

                    new OA\Property(property: "text_after", type: "string", nullable: true),
                ]
            )
        ),
    ]
)]
class QuizMechanic {}
