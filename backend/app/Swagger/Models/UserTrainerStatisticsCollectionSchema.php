<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UserTrainerStatisticsCollection",
    description: "Paginated user trainer statistics",
    type: "object",
    required: ["data", "pagination"],
    properties: [

        new OA\Property(
            property: "data",
            type: "array",
            items: new OA\Items(ref: "#/components/schemas/UserTrainerStatisticsItem")
        ),

        new OA\Property(
            property: "pagination",
            type: "object",
            required: ["page", "per_page", "total", "last_page"],
            properties: [
                new OA\Property(property: "page", type: "integer", example: 1),
                new OA\Property(property: "per_page", type: "integer", example: 20),
                new OA\Property(property: "total", type: "integer", example: 57),
                new OA\Property(property: "last_page", type: "integer", example: 3),
            ]
        ),
    ]
)]
class UserTrainerStatisticsCollectionSchema {}
