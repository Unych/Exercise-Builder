<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "NumericMechanicConfig",
    description: "Configuration for Numeric mechanic",
    type: "object",
    required: ["question_text", "expression", "correct_answer"],
    properties: [
        new OA\Property(
            property: "question_text",
            type: "string",
            example: "Впишите число, чтобы пример стал правильным"
        ),

        new OA\Property(
            property: "expression",
            type: "string",
            example: "X + 2 = 5"
        ),

        new OA\Property(
            property: "missing_part",
            type: "string",
            enum: ["left_operand", "right_operand", "result"],
            example: "left_operand"
        ),

        new OA\Property(
            property: "correct_answer",
            type: "number",
            example: 3
        ),

        new OA\Property(
            property: "operation",
            type: "string",
            example: "+"
        )
    ]
)]
class NumericMechanic {}
