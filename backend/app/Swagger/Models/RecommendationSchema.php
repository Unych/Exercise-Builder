<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "Recommendation",
    properties: [
        new OA\Property(property: "id", type: "integer"),
        new OA\Property(property: "text", type: "string"),
        new OA\Property(property: "image", type: "string", nullable: true),
    ]
)]
class RecommendationSchema {}
