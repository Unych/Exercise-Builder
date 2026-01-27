<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainerChainRequest;
use App\Http\Resources\Admin\TrainerChainCollection;
use App\Http\Resources\Admin\TrainerChainResource;
use App\Models\TrainerChain;
use App\Services\Admin\TrainerChainService;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class AdminTrainerChainController extends Controller
{
    private TrainerChainService $service;

    public function __construct(TrainerChainService $service)
    {
        $this->service = $service;
    }

    #[OA\Get(
        path: "/api/admin/trainer-chains",
        summary: "Admin: List trainer chains",
        description: "Returns paginated list of trainer chains. Admin only.",
        tags: ["Admin Trainer Chains"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(name: "grade", in: "query", required: false, schema: new OA\Schema(type:"integer"))]
    #[OA\Parameter(name: "limit", in: "query", required: false, schema: new OA\Schema(type:"integer"))]
    #[OA\Response(
        response: 200,
        description: "Trainer chain list",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "data",
                    type: "array",
                    items: new OA\Items(ref: "#/components/schemas/TrainerChain")
                ),
                new OA\Property(property: "pagination", type: "object")
            ]
        )
    )]
    public function index()
    {
        try {
            $items = $this->service->list();

            return response()->json(new TrainerChainCollection($items));

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chains list error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/admin/trainer-chains/{trainerChain}",
        summary: "Admin: Get trainer chain details",
        tags: ["Admin Trainer Chains"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type:"integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Trainer chain details",
        content: new OA\JsonContent(ref: "#/components/schemas/TrainerChain")
    )]
    public function show(int $trainerChain)
    {
        try {
            $item = $this->service->find($trainerChain);

            return response()->json(new TrainerChainResource($item));

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chain show error', [
                'id'    => $trainerChain,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/admin/trainer-chains",
        summary: "Admin: Create trainer chain",
        tags: ["Admin Trainer Chains"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: "#/components/schemas/TrainerChain")
    )]
    #[OA\Response(
        response: 201,
        description: "Trainer chain created",
        content: new OA\JsonContent(ref: "#/components/schemas/TrainerChain")
    )]
    public function store(TrainerChainRequest $request)
    {
        try {
            $chain = $this->service->create($request->validated());

            return response()->json(new TrainerChainResource($chain), 201);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chain store error', [
                'payload' => $request->validated(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Put(
        path: "/api/admin/trainer-chains/{trainerChain}",
        summary: "Admin: Update trainer chain",
        tags: ["Admin Trainer Chains"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type:"integer")
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: "#/components/schemas/TrainerChain")
    )]
    #[OA\Response(
        response: 200,
        description: "Trainer chain updated",
        content: new OA\JsonContent(ref: "#/components/schemas/TrainerChain")
    )]
    public function update(TrainerChainRequest $request, TrainerChain $trainerChain)
    {
        try {
            $chain = $this->service->update($trainerChain, $request->validated());

            return response()->json(new TrainerChainResource($chain));

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chain update error', [
                'id'    => $trainerChain->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Delete(
        path: "/api/admin/trainer-chains/{trainerChain}",
        summary: "Admin: Delete trainer chain",
        tags: ["Admin Trainer Chains"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Response(response: 200, description: "Trainer chain deleted")]
    #[OA\Response(response: 422, description: "Cannot delete — has dependencies")]
    public function destroy(TrainerChain $trainerChain)
    {
        try {
            $id = $trainerChain->id;

            $this->service->delete($trainerChain);

            return response()->json([
                'message' => 'Trainer chain deleted successfully',
                'id'      => $id,
            ]);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chain delete error', [
                'id'    => $trainerChain->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
