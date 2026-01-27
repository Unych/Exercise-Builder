<?php

namespace App\Http\Controllers\User;

use App\Exceptions\MechanicException;
use App\Exceptions\TrainerChainSessionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\FinishChainSessionItemRequest;
use App\Http\Requests\User\TrainerChainListRequest;
use App\Http\Requests\User\TrainerListRequest;
use App\Http\Requests\User\TrainerSubmitRequest;
use App\Http\Resources\Admin\RecommendationResource;
use App\Http\Resources\User\TrainerChainActiveSessionResource;
use App\Http\Resources\User\TrainerChainResultResource;
use App\Http\Resources\User\TrainerChainSessionItemResource;
use App\Http\Resources\User\TrainerChainSessionResource;
use App\Http\Resources\User\TrainerCollection;
use App\Http\Resources\User\TrainerResource;
use App\Http\Resources\User\TrainerIntroResource;
use App\Http\Resources\User\UserTrainerStatisticsCollection;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Services\User\RecommendationService;
use App\Services\User\TrainerChainSessionService;
use App\Services\User\TrainerSubmitService;
use App\Services\User\TrainerService;
use App\Services\User\TrainerIntroService;
use App\Services\User\UserTrainerStatisticsService;
use Illuminate\Support\Facades\Log;
use App\Services\User\TrainerChainService;
use App\Http\Resources\User\TrainerChainCollection;
use App\Http\Resources\User\TrainerChainResource;
use OpenApi\Attributes as OA;

class TrainerController extends Controller
{
    private TrainerService             $service;
    private TrainerIntroService        $introService;
    private TrainerChainService        $chainService;
    private RecommendationService      $recommendationService;
    private TrainerSubmitService       $submitService;
    private TrainerChainSessionService $sessionService;
    private UserTrainerStatisticsService $statisticsService;

    public function __construct(
        TrainerService $service,
        TrainerIntroService $introService,
        TrainerChainService $chainService,
        RecommendationService $recommendationService,
        TrainerSubmitService $submitService,
        TrainerChainSessionService $sessionService,
        UserTrainerStatisticsService $statisticsService,
    ) {
        $this->service               = $service;
        $this->introService          = $introService;
        $this->chainService          = $chainService;
        $this->recommendationService = $recommendationService;
        $this->submitService         = $submitService;
        $this->sessionService        = $sessionService;
        $this->statisticsService     = $statisticsService;
    }

    #[OA\Get(
        path: "/api/trainers",
        summary: "Get list of trainers",
        description: "Returns a paginated list of available active trainers with filters.",
        tags: ["User Trainers"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "category",
        in: "query",
        required: false,
        schema: new OA\Schema(type: "string"),
        description: "Filter trainers by category"
    )]
    #[OA\Parameter(
        name: "type",
        in: "query",
        required: false,
        schema: new OA\Schema(type: "string"),
        description: "Filter trainers by mechanic type"
    )]
    #[OA\Parameter(
        name: "limit",
        in: "query",
        required: false,
        schema: new OA\Schema(type: "integer", minimum: 1, maximum: 200),
        description: "Pagination limit"
    )]
    #[OA\Response(
        response: 200,
        description: "List of trainers",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "data", type: "array",
                    items: new OA\Items(ref: "#/components/schemas/UserTrainer")
                ),
                new OA\Property(property: "pagination", type: "object",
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
    public function index(TrainerListRequest $request)
    {
        try {
            $items = $this->service->list(
                $request->validatedFilters(),
                $request->limit()
            );

            return response()->json(new TrainerCollection($items));

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer index error', [
                'error' => $e->getMessage()
            ]);
            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/trainers/{trainer}",
        summary: "Get trainer details",
        description: "Returns full trainer details.",
        tags: ["User Trainers"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "trainer",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Trainer details",
        content: new OA\JsonContent(ref: "#/components/schemas/UserTrainer")
    )]
    #[OA\Response(response: 404, description: "Trainer not found or inactive")]
    public function show(Trainer $trainer)
    {
        try {
            return new TrainerResource(
                $this->service->find($trainer)
            );
        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer show error', [
                'trainer_id' => $trainer->id,
                'error'      => $e->getMessage()
            ]);
            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/trainers/{trainer}/intro",
        summary: "Get trainer intro",
        description: "Returns introduction data for a trainer.",
        tags: ["User Trainers"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "trainer",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Intro data",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "id", type: "integer"),
                new OA\Property(property: "name", type: "string"),
                new OA\Property(property: "image", type: "string", nullable: true),
                new OA\Property(property: "video", type: "string", nullable: true),
                new OA\Property(property: "audio", type: "string", nullable: true),
                new OA\Property(property: "instructions", type: "string", nullable: true),
            ]
        )
    )]
    #[OA\Response(response: 404, description: "Trainer unavailable")]
    public function intro(Trainer $trainer)
    {
        try {
            if (!$trainer->is_active) {
                return response()->json(['message' => 'Тренажёр недоступен'], 404);
            }

            $data = $this->introService->getIntro($trainer);

            return new TrainerIntroResource($data);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer intro error', [
                'trainer_id' => $trainer->id,
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/trainer-chains",
        summary: "Get list of trainer chains",
        description: "Returns a paginated list of trainer chains for the current user.",
        tags: ["User Trainers"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "grade",
                in: "query",
                required: false,
                description: "Filter chains by grade range ID",
                schema: new OA\Schema(type: "integer")
            ),
            new OA\Parameter(
                name: "limit",
                in: "query",
                required: false,
                description: "Pagination limit",
                schema: new OA\Schema(type: "integer", minimum: 1, maximum: 200)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "List of trainer chains",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "array",
                            items: new OA\Items(ref: "#/components/schemas/UserTrainerChain")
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
                        ),
                    ]
                )
            ),
            new OA\Response(response: 500, description: "Internal server error")
        ]
    )]
    public function chains(TrainerChainListRequest $request)
    {
        try {
            $items = $this->chainService->list(
                $request->grade(),
                $request->limit()
            );

            \Log::debug('User chains controller: paginator', [
                'total' => $items->total(),
                'ids'   => $items->getCollection()->pluck('id')->all(),
            ]);

            $userDataMap = $this->chainService->resolveUserDataForCollection(
                $items->getCollection(),
                auth()->id()
            );

            \Log::debug('User chains controller: userDataMap', [
                'map' => $userDataMap,
            ]);

            return response()->json(
                (new TrainerChainCollection($items))
                    ->additional([
                        'user_data_map' => $userDataMap,
                    ])
            );

        } catch (\Throwable $e) {
            \Log::channel('handler_error')->error('User trainer chains error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/trainer-chains/{trainerChain}",
        summary: "Get trainer chain details",
        tags: ["User Trainers"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Chain details",
        content: new OA\JsonContent(ref: "#/components/schemas/UserTrainerChain")
    )]
    public function chainShow($trainerChain)
    {
        try {
            $item = $this->chainService->find((int) $trainerChain);

            $userData = $this->chainService->resolveUserData($item, auth()->id());

            return response()->json((new TrainerChainResource($item))->withUserData($userData));

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('User trainer chain show error', [
                'id'    => $trainerChain,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/recommendation/{id}",
        summary: "Get recommendation by ID",
        tags: ["User Trainers"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Recommendation details",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "id", type: "integer"),
                new OA\Property(property: "text", type: "string"),
                new OA\Property(property: "image", type: "string", nullable: true),
            ]
        )
    )]
    #[OA\Response(response: 404, description: "Not found")]
    public function recommendationById(int $id)
    {
        try {
            $item = $this->recommendationService->find($id);

            return new RecommendationResource($item);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('User recommendation show error', [
                'id'    => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/trainer-chains/{trainerChain}/start-session",
        summary: "Start trainer chain session",
        description: "Starts a new session for a trainer chain for the current user.",
        tags: ["User Sessions"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer"),
        description: "Trainer chain ID"
    )]
    #[OA\Response(
        response: 200,
        description: "Session started successfully",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Session started"),
                new OA\Property(
                    property: "session",
                    ref: "#/components/schemas/TrainerChainSession"
                ),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Business logic error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function startChainSession(TrainerChain $trainerChain)
    {
        try {
            $session = $this->sessionService->startChainSession($trainerChain);

            return response()->json([
                'message' => 'Session started',
                'session' => new TrainerChainSessionResource($session),
            ]);

        } catch (TrainerChainSessionException $e) {

            Log::warning('Start trainer chain session validation error', [
                'chain_id' => $trainerChain->id,
                'user_id'  => auth()->id(),
                'error'    => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (\Throwable $e) {

            Log::channel('handler_error')->error('Start trainer chain session system error', [
                'chain_id' => $trainerChain->id,
                'user_id'  => auth()->id(),
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/trainer-chains/{trainerChain}/sessions/{sessionToken}/start-item/{trainer}",
        summary: "Start trainer chain session item",
        description: "Starts a trainer inside an active chain session. Idempotent operation.",
        tags: ["User Sessions"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer"),
        description: "Trainer chain ID"
    )]
    #[OA\Parameter(
        name: "sessionToken",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "string"),
        description: "Chain session token"
    )]
    #[OA\Parameter(
        name: "trainer",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer"),
        description: "Trainer ID"
    )]
    #[OA\Response(
        response: 200,
        description: "Session item started or already active",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string"),
                new OA\Property(
                    property: "item",
                    ref: "#/components/schemas/TrainerChainSessionItem"
                ),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Business logic error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function startChainSessionItem(
        TrainerChain $trainerChain,
        string $sessionToken,
        Trainer $trainer
    ) {
        try {
            $item = $this->sessionService->startChainSessionItem(
                $trainerChain,
                $sessionToken,
                $trainer
            );

            return response()->json([
                'message' => 'Session item started',
                'item'    => new TrainerChainSessionItemResource($item),
            ]);

        } catch (TrainerChainSessionException $e) {

            Log::warning('Start trainer chain session item validation error', [
                'chain_id'   => $trainerChain->id,
                'trainer_id' => $trainer->id,
                'token'      => $sessionToken,
                'user_id'    => auth()->id(),
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (\Throwable $e) {

            Log::channel('handler_error')->error('Start trainer chain session item system error', [
                'chain_id'   => $trainerChain->id,
                'trainer_id' => $trainer->id,
                'token'      => $sessionToken,
                'user_id'    => auth()->id(),
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/trainer-chains/{trainerChain}/sessions/{sessionToken}/finish-item/{trainer}",
        summary: "Finish trainer chain session item",
        description: "Finishes the current trainer inside the chain session and saves results.",
        tags: ["User Sessions"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Parameter(
        name: "sessionToken",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "string")
    )]
    #[OA\Parameter(
        name: "trainer",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["correct_answers", "total_answers"],
            properties: [
                new OA\Property(property: "correct_answers", type: "integer", example: 3),
                new OA\Property(property: "total_answers", type: "integer", example: 5),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Session item finished",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Session item finished"),
                new OA\Property(
                    property: "item",
                    ref: "#/components/schemas/TrainerChainSessionItem"
                ),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Business logic error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function finishChainSessionItem(
        TrainerChain $trainerChain,
        string $sessionToken,
        Trainer $trainer,
        FinishChainSessionItemRequest $request
    ) {
        try {
            $data = $request->validated();

            $item = $this->sessionService->finishChainSessionItem(
                $trainerChain,
                $trainer,
                $sessionToken,
                $data['correct_answers'],
                $data['total_answers']
            );

            return response()->json([
                'message' => 'Session item finished',
                'item'    => new TrainerChainSessionItemResource($item),
            ]);

        } catch (TrainerChainSessionException $e) {

            Log::warning('Finish trainer chain session item validation error', [
                'chain_id'   => $trainerChain->id,
                'trainer_id' => $trainer->id,
                'token'      => $sessionToken,
                'user_id'    => auth()->id(),
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (\Throwable $e) {

            Log::channel('handler_error')->error('Finish trainer chain session item system error', [
                'chain_id'   => $trainerChain->id,
                'trainer_id' => $trainer->id,
                'token'      => $sessionToken,
                'user_id'    => auth()->id(),
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/trainer-chains/{trainerChain}/sessions/{sessionToken}/finish",
        summary: "Finish trainer chain session",
        description: "Finishes the entire trainer chain session and aggregates results.",
        tags: ["User Sessions"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Parameter(
        name: "sessionToken",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "string")
    )]
    #[OA\Response(
        response: 200,
        description: "Chain session finished",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Chain session finished"),
                new OA\Property(
                    property: "session",
                    ref: "#/components/schemas/TrainerChainSession"
                ),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Business logic error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function finishChainSession(
        TrainerChain $trainerChain,
        string $sessionToken
    ) {
        try {
            $session = $this->sessionService->finishChainSession(
                $trainerChain,
                $sessionToken
            );

            return response()->json([
                'message' => 'Chain session finished',
                'session' => new TrainerChainSessionResource($session),
            ]);

        } catch (TrainerChainSessionException $e) {

            Log::warning('Finish trainer chain session validation error', [
                'chain_id' => $trainerChain->id,
                'token'    => $sessionToken,
                'user_id'  => auth()->id(),
                'error'    => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (\Throwable $e) {

            Log::channel('handler_error')->error('Finish trainer chain session system error', [
                'chain_id' => $trainerChain->id,
                'token'    => $sessionToken,
                'user_id'  => auth()->id(),
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }



    #[OA\Post(
    path: "/api/trainers/{trainer}/submit",
    summary: "Submit answers for trainer",
    description: "Проверяет ответы пользователя для тренажера. Поддерживает все механики.",
    tags: ["User Trainers"],
    security: [["bearerAuth" => []]]
)]
#[OA\Parameter(
    name: "trainer",
    in: "path",
    required: true,
    description: "ID тренажера",
    schema: new OA\Schema(type: "integer")
)]
#[OA\RequestBody(
    required: true,
    description: "Ответ пользователя. Структура зависит от механики тренажера.",
    content: new OA\JsonContent(
        oneOf: [

            /* ---------------------- SINGLE CHOICE ---------------------- */
            new OA\Schema(
                description: "Single choice payload",
                properties: [
                    new OA\Property(
                        property: "selected_option",
                        type: "string",
                        example: "Лягушка"
                    )
                ]
            ),

            /* ------------------------- DROPDOWN ------------------------- */
            new OA\Schema(
                description: "Dropdown payload",
                properties: [
                    new OA\Property(
                        property: "answers",
                        type: "object",
                        additionalProperties: new OA\AdditionalProperties(
                            type: "string"
                        ),
                        example: [
                            "хитрая" => "хитрая",
                            "лесу" => "лесу"
                        ]
                    )
                ]
            ),

            /* --------------------------- QUIZ --------------------------- */
            new OA\Schema(
                description: "Quiz payload",
                properties: [
                    new OA\Property(
                        property: "answers",
                        type: "array",
                        items: new OA\Items(type: "string"),
                        example: ["В Африке"]
                    )
                ]
            ),

            /* -------------------------- NUMERIC -------------------------- */
            new OA\Schema(
                description: "Numeric payload",
                properties: [
                    new OA\Property(
                        property: "answer",
                        type: "number",
                        example: 5
                    )
                ]
            ),

            /* ---------------------- PICTURE CHOICE ---------------------- */
            new OA\Schema(
                description: "Picture-choice payload",
                properties: [
                    new OA\Property(
                        property: "selected_index",
                        type: "integer",
                        example: 1
                    )
                ]
            ),
        ]
    )
)]
#[OA\Response(
    response: 200,
    description: "Результат проверки ответа",
    content: new OA\JsonContent(
        oneOf: [

            /* ---------- SINGLE CHOICE RESULT ---------- */
            new OA\Schema(
                properties: [
                    new OA\Property(property: "is_correct", type: "boolean"),
                    new OA\Property(property: "correct_option", type: "string"),
                    new OA\Property(property: "feedback", type: "string")
                ]
            ),

            /* ---------- DROPDOWN RESULT ---------- */
            new OA\Schema(
                properties: [
                    new OA\Property(property: "correct_count", type: "integer"),
                    new OA\Property(property: "total", type: "integer"),
                    new OA\Property(property: "is_passed", type: "boolean"),
                    new OA\Property(property: "feedback", type: "string")
                ]
            ),

            /* ---------- QUIZ RESULT ---------- */
            new OA\Schema(
                properties: [
                    new OA\Property(property: "correct_count", type: "integer"),
                    new OA\Property(property: "total", type: "integer"),
                    new OA\Property(property: "is_passed", type: "boolean"),
                    new OA\Property(
                        property: "details",
                        type: "array",
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: "question_index", type: "integer"),
                                new OA\Property(property: "correct", type: "boolean")
                            ]
                        )
                    )
                ]
            ),

            /* ---------- NUMERIC RESULT ---------- */
            new OA\Schema(
                properties: [
                    new OA\Property(property: "is_correct", type: "boolean"),
                    new OA\Property(property: "correct_answer", type: "number"),
                    new OA\Property(property: "feedback", type: "string")
                ]
            ),

            /* ---------- PICTURE RESULT ---------- */
            new OA\Schema(
                properties: [
                    new OA\Property(property: "is_correct", type: "boolean")
                ]
            )
        ]
    )
)]
#[OA\Response(response: 422, description: "Ошибка механики")]
#[OA\Response(response: 500, description: "Internal server error")]
    public function submit(TrainerSubmitRequest $request, Trainer $trainer)
    {
        try {
            if (!$trainer->is_active) {
                return response()->json(['message' => 'Тренажёр недоступен'], 404);
            }

            $result = $this->submitService->submit($trainer, $request->validated());

            return response()->json($result);

        } catch (MechanicException $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 422);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Trainer submit error', [
                'trainer_id' => $trainer->id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/trainer-chains/{trainerChain}/active-session",
        summary: "Get active trainer chain session",
        description: "Returns active chain session and current exercise if exists",
        tags: ["User Sessions"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(
        response: 200,
        description: "Active session state",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "session",
                    ref: "#/components/schemas/TrainerChainSession",
                    nullable: true
                ),
                new OA\Property(
                    property: "current_item",
                    ref: "#/components/schemas/TrainerChainSessionItem",
                    nullable: true
                ),
            ]
        )
    )]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function activeChainSession(TrainerChain $trainerChain)
    {
        try {
            $data = $this->sessionService->getActiveChainSession($trainerChain);

            if ($data === null) {
                return response()->json(
                    new TrainerChainActiveSessionResource([
                        'session' => null,
                        'current_item' => null,
                    ])
                );
            }

            return response()->json(
                new TrainerChainActiveSessionResource($data)
            );

        } catch (\Throwable $e) {

            \Log::channel('handler_error')->error('Get active chain session error', [
                'chain_id' => $trainerChain->id,
                'user_id'  => auth()->id(),
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/trainer-chains/{trainerChain}/results",
        summary: "Get trainer chain results",
        tags: ["User Sessions"]
    )]
    #[OA\Security([["bearerAuth" => []]])]
    #[OA\Parameter(
        name: "trainerChain",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer"),
        description: "Trainer chain ID"
    )]
    #[OA\Response(
        response: 200,
        description: "Finished chain results",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "data",
                    ref: "#/components/schemas/TrainerChainResult"
                )
            ]
        )
    )]
    #[OA\Response(response: 404, description: "Results not found")]
    public function results(TrainerChain $trainerChain)
    {
        try {
            $data = $this->sessionService->getFinishedChainResult($trainerChain);

            return new TrainerChainResultResource($data);

        } catch (TrainerChainSessionException $e) {
            Log::warning('Load chain results validation error', [
                'chain_id' => $trainerChain->id,
                'user_id'  => auth()->id(),
                'error'    => $e->getMessage(),
            ]);

            return response()->json(['message' => $e->getMessage()], 404);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Load chain results system error', [
                'chain_id' => $trainerChain->id,
                'user_id'  => auth()->id(),
                'error'    => $e->getMessage(),
                'trace'    => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Get(
        path: "/api/user/trainers/statistics",
        summary: "Get user trainers statistics history",
        description: "Returns history of all completed trainers for current user",
        tags: ["User Statistics"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\Parameter(
        name: "limit",
        in: "query",
        required: false,
        description: "Pagination limit",
        schema: new OA\Schema(type: "integer", minimum: 1, maximum: 100)
    )]
    #[OA\Response(
        response: 200,
        description: "User trainer statistics",
        content: new OA\JsonContent(
            ref: "#/components/schemas/UserTrainerStatisticsCollection"
        )
    )]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function userHistory()
    {
        try {
            $limit = min(max((int) request()->get('limit', 20), 1), 100);

            $items = $this->statisticsService->history(auth()->id(), $limit);

            return response()->json(
                new UserTrainerStatisticsCollection($items)
            );
        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('User trainer statistics error', [
                'user_id' => auth()->id(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

}
