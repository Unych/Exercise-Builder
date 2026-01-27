<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrainerRequest;
use App\Http\Requests\Admin\UpdateTrainerRequest;
use App\Http\Requests\Admin\TrainerListRequest;
use App\Http\Resources\Admin\TrainerResource;
use App\Models\Trainer;
use App\Models\TrainerSession;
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
            if ($trainer->sessions()->count() > 0) {
                return response()->json([
                    'message' => 'Невозможно удалить — есть связанные сессии'
                ], 422);
            }

            if ($trainer->image && Storage::exists($trainer->image)) {
                Storage::delete($trainer->image);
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

    public function endSession(Trainer $trainer, $sessionToken)
    {
        // Найти сессию по токену и ID тренажера
        $session = TrainerSession::where('trainer_id', $trainer->id)
            ->where('session_token', $sessionToken)
            ->first();

        if (!$session) {
            return response()->json(['message' => 'Сессия не найдена'], 404);
        }

        $session->end_time = now();
        $session->save();

        return response()->json(['message' => 'Сессия успешно завершена']);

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
        // Получаем список пользователей, которые использовали тренажер
        $userStats = $trainer->sessions()
            ->with('user')
            ->select('user_id')
            ->selectRaw('COUNT(*) as sessions_count')
            ->selectRaw('MAX(points_earned) as best_score')
            ->selectRaw('AVG(points_earned) as average_score')
            ->selectRaw('MAX(completed_at) as last_session_date')
            ->groupBy('user_id')
            ->get()
            ->map(function ($session) {
                return [
                    'user_id' => $session->user_id,
                    'user_name' => $session->user ? $session->user->name : 'Неизвестный пользователь',
                    'sessions_count' => $session->sessions_count,
                    'best_score' => round($session->best_score),
                    'average_score' => round($session->average_score, 1),
                    'last_session_date' => $session->last_session_date
                ];
            });

        return response()->json([
            'user_stats' => $userStats
        ]);
    }
}
