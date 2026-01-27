<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "AdminTrainerChainStatisticsCollection",
    type: "object",
    required: ["data", "pagination"],
    properties: [

        new OA\Property(
            property: "data",
            type: "array",
            items: new OA\Items(ref: "#/components/schemas/AdminTrainerChainStatisticsItem")
        ),

        new OA\Property(
            property: "pagination",
            type: "object",
            required: ["page", "per_page", "total", "last_page"],
            properties: [
                new OA\Property(property: "page", type: "integer", example: 1),
                new OA\Property(property: "per_page", type: "integer", example: 10),
                new OA\Property(property: "total", type: "integer", example: 25),
                new OA\Property(property: "last_page", type: "integer", example: 3),
            ]
        ),
    ]
)]
class AdminTrainerChainStatisticsCollectionSchema {}
