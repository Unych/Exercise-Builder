<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "TrainerDetailInChain",
    description: "Detailed representation of a trainer inside a chain",
    properties: [
        new OA\Property(property: "id", type: "integer"),
        new OA\Property(property: "name", type: "string"),
        new OA\Property(property: "is_completed", type: "boolean"),
    ]
)]
class TrainerDetailInChain {}
