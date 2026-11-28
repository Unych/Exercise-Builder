<?php

namespace App\Http\Controllers\User;

use App\Exceptions\MechanicException;
use App\Exceptions\TrainerChainSessionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\FinishChainSessionItemRequest;
use App\Http\Requests\User\TrainerChainListRequest;
use App\Http\Requests\User\TrainerListRequest;
use App\Http\Requests\User\TrainerSubmitRequest;
use App\Http\Resources\RecommendationResource;
use App\Http\Resources\User\TrainerChainActiveSessionResource;
use App\Http\Resources\User\TrainerChainCollection;
use App\Http\Resources\User\TrainerChainResource;
use App\Http\Resources\User\TrainerChainResultResource;
use App\Http\Resources\User\TrainerChainSessionItemResource;
use App\Http\Resources\User\TrainerChainSessionResource;
use App\Http\Resources\User\TrainerCollection;
use App\Http\Resources\User\TrainerIntroResource;
use App\Http\Resources\User\TrainerResource;
use App\Http\Resources\User\UserTrainerStatisticsCollection;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Repositories\RecommendationRepository;
use App\Repositories\TrainerChainRepository;
use App\Repositories\TrainerChainSessionRepository;
use App\Repositories\TrainerRepository;
use App\Services\User\TrainerChainService;
use App\Services\User\TrainerChainSessionService;
use App\Services\User\TrainerService;
use App\Services\User\TrainerSubmitService;
use Illuminate\Support\Facades\Log;
use Throwable;

class TrainerController extends Controller
{
    public function __construct(
        private readonly TrainerRepository $trainerRepository,
        private readonly TrainerChainRepository $trainerChainRepository,
        private readonly TrainerService $trainerService,
        private readonly TrainerChainService $trainerChainService,
        private readonly RecommendationRepository $recommendationRepository,
        private readonly TrainerSubmitService $trainerSubmitService,
        private readonly TrainerChainSessionService $trainerChainSessionService,
        private readonly TrainerChainSessionRepository $trainerChainSessionRepository,
    ) {}

    /**
     * Get list of trainers
     *
     * Returns a paginated list of available active trainers with filters.
     *
     * @group User Trainers
     *
     * @authenticated
     *
     * @queryParam category string Filter trainers by category Example: example
     * @queryParam type string Filter trainers by mechanic type Example: example
     * @queryParam limit integer Pagination limit Minimum: 1. Maximum: 200. Example: 200
     * @queryParam page integer Minimum: 1. Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_index-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Invalid filters or pagination"
     *
     * @responseField data.mechanic_config object|array|null Mechanic configuration.
     * @responseField data.timer ?boolean Timer flag.
     * @responseField data.is_active ?boolean Active flag.
     */
    public function index(TrainerListRequest $request)
    {
        try {
            $items = $this->trainerRepository->paginateActive(
                $request->filters(),
                $request->perPage(),
                $request->user()->id,
            );

            return response()->json(new TrainerCollection($items));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer index error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get trainer details
     *
     * Returns full trainer details.
     *
     * @group User Trainers
     *
     * @authenticated
     *
     * @urlParam trainer integer required  Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_show-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 404 scenario="Route-bound trainer not found"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     *
     * @responseField data.mechanic_config object|array|null Mechanic configuration.
     * @responseField data.timer ?boolean Timer flag.
     * @responseField data.is_active ?boolean Active flag.
     */
    public function show(Trainer $trainer)
    {
        try {
            $trainer = $this->trainerService->ensureActive($trainer);
            $this->trainerRepository->loadCompletionForUser(
                $trainer->newCollection([$trainer]),
                auth()->id(),
            );

            return new TrainerResource($trainer);
        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer show error', [
                'trainer_id' => $trainer->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get trainer intro
     *
     * Returns introduction data for a trainer.
     *
     * @group User Trainers
     *
     * @authenticated
     *
     * @urlParam trainer integer required  Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_intro-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 404 scenario="Trainer unavailable"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function intro(Trainer $trainer)
    {
        try {
            if (! $trainer->is_active) {
                return response()->json(['message' => 'Тренажёр недоступен'], 404);
            }

            return new TrainerIntroResource($trainer);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer intro error', [
                'trainer_id' => $trainer->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get list of trainer chains
     *
     * Returns a paginated list of trainer chains for the current user.
     *
     * @group User Trainers
     *
     * @authenticated
     *
     * @queryParam grade integer Filter chains by grade range ID Example: 1
     * @queryParam limit integer Pagination limit Minimum: 1. Maximum: 200. Example: 20
     * @queryParam page integer Minimum: 1. Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_chains-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Invalid filters or pagination"
     */
    public function chains(TrainerChainListRequest $request)
    {
        try {
            $items = $this->trainerChainRepository->paginateActive(
                $request->grade(),
                $request->perPage()
            );

            $userDataMap = $this->trainerChainService->resolveUserDataForCollection(
                $items->getCollection(),
                auth()->id()
            );

            return response()->json(
                (new TrainerChainCollection($items))
                    ->withUserDataMap($userDataMap)
            );

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('User trainer chains error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get trainer chain details
     *
     * @group User Trainers
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required  Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_chainShow-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function chainShow($trainerChain)
    {
        try {
            $item = $this->trainerChainRepository->findActiveOrFail((int) $trainerChain);

            $userData = $this->trainerChainService->resolveUserData($item, auth()->id());

            return response()->json((new TrainerChainResource($item))->withUserData($userData));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('User trainer chain show error', [
                'id' => $trainerChain,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get recommendation by ID
     *
     * @group User Trainers
     *
     * @authenticated
     *
     * @urlParam recommendation integer required  Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_recommendationById-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function recommendationById(int $id)
    {
        try {
            $item = $this->recommendationRepository->findOrFail($id);

            return new RecommendationResource($item);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('User recommendation show error', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Start trainer chain session
     *
     * Starts a new session for a trainer chain for the current user.
     *
     * @group User Sessions
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required Trainer chain ID Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_startChainSession-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Business logic error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Bound model not found; results also returns 404 when no finished result exists."
     */
    public function startChainSession(TrainerChain $trainerChain)
    {
        try {
            $session = $this->trainerChainSessionService->startChainSession($trainerChain);

            return response()->json([
                'message' => 'Session started',
                'session' => new TrainerChainSessionResource($session),
            ]);

        } catch (TrainerChainSessionException $e) {

            Log::warning('Start trainer chain session validation error', [
                'chain_id' => $trainerChain->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (Throwable $e) {

            Log::channel('handler_error')->error('Start trainer chain session system error', [
                'chain_id' => $trainerChain->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Start trainer chain session item
     *
     * Starts a trainer inside an active chain session. Idempotent operation.
     *
     * @group User Sessions
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required Trainer chain ID Example: 1
     * @urlParam sessionToken string required Chain session token Example: example
     * @urlParam trainer integer required Trainer ID Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_startChainSessionItem-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Business logic error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Bound model not found; results also returns 404 when no finished result exists."
     */
    public function startChainSessionItem(
        TrainerChain $trainerChain,
        string $sessionToken,
        Trainer $trainer
    ) {
        try {
            $item = $this->trainerChainSessionService->startChainSessionItem(
                $trainerChain,
                $sessionToken,
                $trainer
            );

            return response()->json([
                'message' => 'Session item started',
                'item' => new TrainerChainSessionItemResource($item),
            ]);

        } catch (TrainerChainSessionException $e) {

            Log::warning('Start trainer chain session item validation error', [
                'chain_id' => $trainerChain->id,
                'trainer_id' => $trainer->id,
                'token' => $sessionToken,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (Throwable $e) {

            Log::channel('handler_error')->error('Start trainer chain session item system error', [
                'chain_id' => $trainerChain->id,
                'trainer_id' => $trainer->id,
                'token' => $sessionToken,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Finish trainer chain session item
     *
     * Finishes the current trainer inside the chain session and saves results.
     *
     * @group User Sessions
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required  Example: 1
     * @urlParam sessionToken string required  Example: example
     * @urlParam trainer integer required  Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_finishChainSessionItem-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Business logic error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Bound model not found; results also returns 404 when no finished result exists."
     */
    public function finishChainSessionItem(
        TrainerChain $trainerChain,
        string $sessionToken,
        Trainer $trainer,
        FinishChainSessionItemRequest $request
    ) {
        try {
            $data = $request->validated();

            $item = $this->trainerChainSessionService->finishChainSessionItem(
                $trainerChain,
                $trainer,
                $sessionToken,
                $data['correct_answers'],
                $data['total_answers']
            );

            return response()->json([
                'message' => 'Session item finished',
                'item' => new TrainerChainSessionItemResource($item),
            ]);

        } catch (TrainerChainSessionException $e) {

            Log::warning('Finish trainer chain session item validation error', [
                'chain_id' => $trainerChain->id,
                'trainer_id' => $trainer->id,
                'token' => $sessionToken,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (Throwable $e) {

            Log::channel('handler_error')->error('Finish trainer chain session item system error', [
                'chain_id' => $trainerChain->id,
                'trainer_id' => $trainer->id,
                'token' => $sessionToken,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Finish trainer chain session
     *
     * Finishes the entire trainer chain session and aggregates results.
     *
     * @group User Sessions
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required  Example: 1
     * @urlParam sessionToken string required  Example: example
     *
     * @responseFile 200 docs/responses/TrainerController_finishChainSession-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     *
     * @responseFile 422 docs/responses/TrainerController_finishChainSession-422.json
     *
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Bound model not found; results also returns 404 when no finished result exists."
     */
    public function finishChainSession(
        TrainerChain $trainerChain,
        string $sessionToken
    ) {
        try {
            $session = $this->trainerChainSessionService->finishChainSession(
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
                'token' => $sessionToken,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (Throwable $e) {

            Log::channel('handler_error')->error('Finish trainer chain session system error', [
                'chain_id' => $trainerChain->id,
                'token' => $sessionToken,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Submit answers for trainer
     *
     * Проверяет ответы пользователя для тренажера. Поддерживает все механики.
     *
     * @group User Trainers
     *
     * @authenticated
     *
     * @urlParam trainer integer required ID тренажера Example: 1
     *
     * @bodyParam answer number Required for numeric; numeric strings are also accepted. Example: 42
     * @bodyParam selected_option string Required for single_choice; use an option label. Example: A
     * @bodyParam selected_index integer Required for picture_choice; zero-based index. Example: 0
     * @bodyParam answers object Required for dropdown/quiz; keys are configured correct labels. Example: {"A":"A"}
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Ошибка механики"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 429 scenario="Too many requests"
     * @response 404 scenario="Trainer missing or inactive"
     *
     * @responseFile status=200 scenario="dropdown" docs/responses/TrainerController_submit-200-dropdown.json
     * @responseFile status=200 scenario="numeric" docs/responses/TrainerController_submit-200-numeric.json
     * @responseFile status=200 scenario="picture_choice" docs/responses/TrainerController_submit-200-picture_choice.json
     * @responseFile status=200 scenario="quiz" docs/responses/TrainerController_submit-200-quiz.json
     * @responseFile status=200 scenario="single_choice" docs/responses/TrainerController_submit-200-single_choice.json
     *
     * @responseField correct_answer number|string Original numeric configuration value; may be a numeric string.
     */
    public function submit(TrainerSubmitRequest $request, Trainer $trainer)
    {
        try {
            if (! $trainer->is_active) {
                return response()->json(['message' => 'Тренажёр недоступен'], 404);
            }

            $result = $this->trainerSubmitService->submit($trainer, $request->validated());

            return response()->json($result);

        } catch (MechanicException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer submit error', [
                'trainer_id' => $trainer->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get active trainer chain session
     *
     * Returns active chain session and current exercise if exists
     *
     * @group User Sessions
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required  Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_activeChainSession-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Bound model not found; results also returns 404 when no finished result exists."
     *
     * @responseField session ?object Active session, or null.
     * @responseField current_item ?object Current item, or null.
     */
    public function activeChainSession(TrainerChain $trainerChain)
    {
        try {
            $data = $this->trainerChainSessionService->getActiveChainSession($trainerChain);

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

        } catch (Throwable $e) {

            Log::channel('handler_error')->error('Get active chain session error', [
                'chain_id' => $trainerChain->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get trainer chain results
     *
     * @group User Sessions
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required Trainer chain ID Example: 1
     *
     * @responseFile 200 docs/responses/TrainerController_results-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 404 scenario="Bound model not found; results also returns 404 when no finished result exists."
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function results(TrainerChain $trainerChain)
    {
        try {
            $data = $this->trainerChainSessionService->getFinishedChainResult($trainerChain);

            return new TrainerChainResultResource($data);

        } catch (TrainerChainSessionException $e) {
            Log::warning('Load chain results validation error', [
                'chain_id' => $trainerChain->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => $e->getMessage()], 404);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Load chain results system error', [
                'chain_id' => $trainerChain->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get user trainers statistics history
     *
     * limit is cast to integer and clamped to 1–100, not rejected with 422.
     *
     * @group User Statistics
     *
     * @authenticated
     *
     * @queryParam limit integer Pagination limit Minimum: 1. Maximum: 100. Example: 20
     * @queryParam page integer Minimum: 1. Example: 1
     *
     * @responseField data.description ?string Trainer description.
     * @responseField data.finished_at ?string Finish date, or null.
     *
     * @responseFile 200 docs/responses/TrainerController_userHistory-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function userHistory()
    {
        try {
            $limit = min(max((int) request()->get('limit', 20), 1), 100);

            $items = $this->trainerChainSessionRepository->paginateUserHistory(auth()->id(), $limit);

            return response()->json(
                new UserTrainerStatisticsCollection($items)
            );
        } catch (Throwable $e) {
            Log::channel('handler_error')->error('User trainer statistics error', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
