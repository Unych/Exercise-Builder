<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecommendationRequest;
use App\Http\Resources\Admin\RecommendationResource;
use App\Models\Recommendation;
use App\Services\Admin\RecommendationService;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class AdminRecommendationController extends Controller
{
    private RecommendationService $service;

    public function __construct(RecommendationService $service)
    {
        $this->service = $service;
    }

    #[OA\Get(
        path: "/api/admin/recommendations",
        summary: "Admin: List recommendations",
        description: "Returns paginated list of all recommendations. Admin only.",
        tags: ["Admin Recommendations"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Response(
        response: 200,
        description: "List of recommendations",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "data",
                    type: "array",
                    items: new OA\Items(ref: "#/components/schemas/Recommendation")
                ),
                new OA\Property(
                    property: "pagination",
                    type: "object",
                    properties: [
                        new OA\Property(property: "page", type: "integer"),
                        new OA\Property(property: "per_page", type: "integer"),
                        new OA\Property(property: "total", type: "integer"),
                        new OA\Property(property: "last_page", type: "integer"),
                    ]
                )
            ]
        )
    )]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function index()
    {
        try {
            return response()->json($this->service->list());

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Recommendations index error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/admin/recommendations/{id}",
        summary: "Admin: Get recommendation by ID",
        tags: ["Admin Recommendations"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "Recommendation ID",
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Recommendation found",
        content: new OA\JsonContent(ref: "#/components/schemas/Recommendation")
    )]
    #[OA\Response(response: 404, description: "Not found")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function show($id)
    {
        try {
            return response()->json(new RecommendationResource(
                $this->service->find($id)
            ));

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Recommendation show error', [
                'id'    => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/admin/recommendations",
        summary: "Admin: Create recommendation",
        tags: ["Admin Recommendations"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["text"],
            properties: [
                new OA\Property(property: "text", type: "string"),
                new OA\Property(property: "image", type: "string", nullable: true)
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Recommendation created",
        content: new OA\JsonContent(ref: "#/components/schemas/Recommendation")
    )]
    #[OA\Response(response: 422, description: "Validation error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function store(RecommendationRequest $request)
    {
        try {
            $rec = $this->service->create($request->validated());

            return (new RecommendationResource($rec))
                ->response()
                ->setStatusCode(201);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Recommendation store error', [
                'payload' => $request->validated(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Put(
        path: "/api/admin/recommendations/{id}",
        summary: "Admin: Update recommendation",
        tags: ["Admin Recommendations"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "text", type: "string"),
                new OA\Property(property: "image", type: "string", nullable: true)
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Recommendation updated",
        content: new OA\JsonContent(ref: "#/components/schemas/Recommendation")
    )]
    #[OA\Response(response: 404, description: "Not found")]
    #[OA\Response(response: 422, description: "Validation error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function update(RecommendationRequest $request, Recommendation $recommendation)
    {
        try {
            $updated = $this->service->update($recommendation, $request->validated());

            return new RecommendationResource($updated);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Recommendation update error', [
                'id'      => $recommendation->id,
                'payload' => $request->validated(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Delete(
        path: "/api/admin/recommendations/{id}",
        summary: "Admin: Delete recommendation",
        tags: ["Admin Recommendations"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Recommendation deleted",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string")
            ]
        )
    )]
    #[OA\Response(response: 404, description: "Not found")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function destroy(Recommendation $recommendation)
    {
        try {
            $this->service->delete($recommendation);

            return response()->json(['message' => 'Deleted']);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Recommendation destroy error', [
                'id'    => $recommendation->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
