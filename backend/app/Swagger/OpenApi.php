<?php

namespace App\Swagger;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: "API",
    version: "1.0.0",
    description: "API documentation"
)]
#[OA\Server(
    url: "http://localhost",
    description: "Local Development Server"
)]
#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer",
    bearerFormat: "JWT"
)]

#[OA\OpenApi(
    tags: [
        new OA\Tag(name: "Authentication", description: "Auth endpoints for users"),
        new OA\Tag(name: "User General", description: "Common methods for the user"),
        new OA\Tag(name: "User Trainers", description: "Trainers list for the user"),
        new OA\Tag(name: "User Sessions", description: "User Sessions"),
        new OA\Tag(name: "User Statistics", description: "User statistics"),
        new OA\Tag(name: "Admin Users", description: "Admin user management"),
        new OA\Tag(name: "Admin Trainers", description: "Admin trainer management"),
        new OA\Tag(name: "Admin Trainer Chains", description: "Admin trainer chains"),
        new OA\Tag(name: "Admin Statistics", description: "Admin statistics"),
        new OA\Tag(name: "Admin Recommendations", description: "Admin recommendations"),
        new OA\Tag(name: "Admin Media", description: "File uploads and media management"),
    ]
)]
class OpenApi {}
