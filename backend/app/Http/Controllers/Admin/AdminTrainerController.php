<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrainerRequest;
use App\Http\Requests\Admin\UpdateTrainerRequest;
use App\Http\Requests\Admin\TrainerListRequest;
use App\Http\Resources\Admin\TrainerResource;
use App\Models\Trainer;
use App\Models\TrainerChainSessionItem;
use App\Services\Admin\TrainerService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;

class AdminTrainerController extends Controller
{
    private TrainerService $service;

    public function __construct(TrainerService $service)
    {
        $this->service = $service;
    }

    #[OA\Get(
        path: "/api/admin/trainers",
        summary: "Admin: List trainers",
        description: "Returns paginated list of trainers. Admin only.",
        tags: ["Admin Trainers"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(name: "category", in: "query", schema: new OA\Schema(type: "string"))]
    #[OA\Parameter(name: "type", in: "query", schema: new OA\Schema(type: "string"))]
    #[OA\Parameter(name: "active", in: "query", schema: new OA\Schema(type: "boolean"))]
    #[OA\Parameter(name: "limit", in: "query", schema: new OA\Schema(type: "integer"))]
    #[OA\Response(
        response: 200,
        description: "Trainer list",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "data", type: "array", items: new OA\Items(ref: "#/components/schemas/Trainer")),
                new OA\Property(property: "pagination", type: "object"),
            ]
        )
    )]
    public function index(TrainerListRequest $request)
    {
        try {
            $items = $this->service->list(
                $request->filters(),
                $request->limit()
            );

            return response()->json($items);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer index error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/admin/trainers/{trainer}",
        summary: "Admin: Get trainer",
        tags: ["Admin Trainers"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "trainer",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Trainer details",
        content: new OA\JsonContent(ref: "#/components/schemas/Trainer")
    )]
    public function show(Trainer $trainer)
    {
        try {
            return response()->json($this->service->find($trainer));

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer show error', [
                'id'    => $trainer->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/admin/trainers",
        summary: "Admin: Create trainer",
        tags: ["Admin Trainers"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: "#/components/schemas/Trainer")
    )]
    #[OA\Response(
        response: 201,
        description: "Trainer created",
        content: new OA\JsonContent(ref: "#/components/schemas/Trainer")
    )]
    public function store(StoreTrainerRequest $request)
    {
        try {
            $trainer = $this->service->create($request->validated());

            return (new TrainerResource($trainer))
                ->response()
                ->setStatusCode(201);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer store error', [
                'payload' => $request->validated(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Put(
        path: "/api/admin/trainers/{trainer}",
        summary: "Admin: Update trainer",
        tags: ["Admin Trainers"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(name: "trainer", in: "path", required: true, schema: new OA\Schema(type:"integer"))]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref:"#/components/schemas/Trainer"))]
    #[OA\Response(response:200, description:"Updated", content:new OA\JsonContent(ref:"#/components/schemas/Trainer"))]
    public function update(UpdateTrainerRequest $request, Trainer $trainer)
    {
        try {
            $updated = $this->service->update($trainer, $request->validated());

            return new TrainerResource($updated);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer update error', [
                'id'      => $trainer->id,
                'payload' => $request->validated(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Delete(
        path: "/api/admin/trainers/{trainer}",
        summary: "Admin: Delete trainer",
        tags: ["Admin Trainers"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Response(response:200, description:"Deleted")]
    public function destroy(Trainer $trainer)
    {
        try {
            $hasSessionItems = TrainerChainSessionItem::where('trainer_id', $trainer->id)->exists();

            if ($hasSessionItems) {
                return response()->json([
                    'message' => 'Невозможно удалить — есть связанные сессии'
                ], 422);
            }

            if ($trainer->image && Storage::disk('public')->exists($trainer->image)) {
                Storage::disk('public')->delete($trainer->image);
            }

            $this->service->delete($trainer);

            return response()->json(['message' => 'Deleted']);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer destroy error', [
                'id'    => $trainer->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/admin/trainers/{trainer}/toggle",
        summary: "Admin: Toggle trainer active status",
        tags: ["Admin Trainers"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Response(response:200, description:"Status toggled")]
    public function toggleStatus(Trainer $trainer)
    {


        $trainer->is_active = !$trainer->is_active;
        $trainer->save();

        return response()->json([
            'message' => $trainer->is_active
                ? 'Тренажер успешно активирован'
                : 'Тренажер успешно деактивирован',
            'is_active' => $trainer->is_active
        ]);

    }

    #[OA\Get(
        path: "/api/admin/trainers/{trainer}/stats",
        summary: "Admin: Trainer usage statistics",
        tags: ["Admin Trainers"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Response(
        response:200,
        description:"Trainer stats",
        content:new OA\JsonContent(
            properties:[
                new OA\Property(property:"user_stats", type:"array", items:new OA\Items(type:"object"))
            ]
        )
    )]
    public function getStats(Trainer $trainer)
    {
        try {
            $userStats = TrainerChainSessionItem::query()
                ->where('trainer_chain_session_items.trainer_id', $trainer->id)
                ->where('trainer_chain_session_items.is_completed', true)
                ->join('trainer_chain_sessions', 'trainer_chain_session_items.chain_session_id', '=', 'trainer_chain_sessions.id')
                ->join('users', 'trainer_chain_sessions.user_id', '=', 'users.id')
                ->groupBy('trainer_chain_sessions.user_id', 'users.name')
                ->selectRaw('trainer_chain_sessions.user_id as user_id')
                ->selectRaw('users.name as user_name')
                ->selectRaw('COUNT(trainer_chain_session_items.id) as sessions_count')
                ->selectRaw('MAX(trainer_chain_session_items.correct_answers) as best_score')
                ->selectRaw('AVG(CASE WHEN trainer_chain_session_items.total_answers > 0
                                       THEN trainer_chain_session_items.correct_answers / trainer_chain_session_items.total_answers
                                       ELSE 0 END) as average_score')
                ->selectRaw('MAX(trainer_chain_session_items.finished_at) as last_session_date')
                ->get()
                ->map(fn ($row) => [
                    'user_id'           => (int) $row->user_id,
                    'user_name'         => $row->user_name ?? 'Неизвестный пользователь',
                    'sessions_count'    => (int) $row->sessions_count,
                    'best_score'        => (int) $row->best_score,
                    'average_score'     => round((float) $row->average_score, 2),
                    'last_session_date' => $row->last_session_date,
                ]);

            return response()->json(['user_stats' => $userStats]);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer stats error', [
                'trainer_id' => $trainer->id,
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
