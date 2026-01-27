<?php

namespace App\Swagger\Models;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "User",
    title: "User",
    description: "User profile data",
    type: "object"
)]
class UserSchema
{
    #[OA\Property(property: "id", type: "integer", example: 1)]
    public int $id;

    #[OA\Property(property: "name", type: "string", example: "Иван Иванов")]
    public string $name;

    #[OA\Property(property: "email", type: "string", format: "email", example: "ivan@example.com")]
    public string $email;

    #[OA\Property(property: "role", type: "string", example: "student")]
    public string $role;

    #[OA\Property(property: "birthday", type: "string", format: "date", nullable: true)]
    public ?string $birthday;

    #[OA\Property(
        property: "grade_range",
        description: "Grade range",
        nullable: true,
        properties: [
            new OA\Property(property: "id", type: "integer", example: 1),
            new OA\Property(property: "label", type: "string", example: "1–4 класс"),
        ]
    )]
    public ?array $gradeRange;

    #[OA\Property(property: "photo", type: "string", nullable: true)]
    public ?string $photo;

    #[OA\Property(property: "created_at", type: "string", format: "date-time")]
    public string $createdAt;
}
