<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrainerRequest;
use App\Http\Requests\Admin\TrainerListRequest;
use App\Http\Requests\Admin\UpdateTrainerRequest;
use App\Http\Resources\Admin\TrainerCollection;
use App\Http\Resources\Admin\TrainerResource;
use App\Models\Trainer;
use App\Repositories\TrainerRepository;
use App\Services\Admin\TrainerService;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminTrainerController extends Controller
{
    public function __construct(
        private readonly TrainerRepository $trainerRepository,
        private readonly TrainerService $trainerService,
    ) {}

    /**
     * Admin: List trainers
     *
     * Returns paginated list of trainers. Admin only.
     *
     * @group Admin Trainers
     *
     * @authenticated
     *
     * @queryParam category string  Example: example
     * @queryParam type string  Example: example
     * @queryParam active integer Use 1 or 0. Existing behavior: 0 is removed by the filter parser, so no active filter is applied. Allowed: 0, 1. Example: 0
     * @queryParam limit integer Minimum: 1. Maximum: 200. Example: 20
     * @queryParam page integer Minimum: 1. Example: 1
     *
     * @responseFile 200 docs/responses/AdminTrainerController_index-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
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
            $items = $this->trainerRepository->paginateForAdmin(
                $request->filters(),
                $request->perPage()
            );

            return response()->json(new TrainerCollection($items));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer index error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Get trainer
     *
     * @group Admin Trainers
     *
     * @authenticated
     *
     * @urlParam trainer integer required  Example: 1
     *
     * @responseFile 200 docs/responses/AdminTrainerController_show-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Route-bound trainer not found"
     *
     * @responseField mechanic_config object|array|null Mechanic configuration.
     * @responseField timer ?boolean Timer flag.
     * @responseField is_active ?boolean Active flag.
     */
    public function show(Trainer $trainer)
    {
        try {
            return response()->json(new TrainerResource($trainer));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer show error', [
                'id' => $trainer->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Create trainer
     *
     * @group Admin Trainers
     *
     * @authenticated
     *
     * @bodyParam type string required Trainer mechanic. Example: numeric
     * @bodyParam mechanic_config object required Configuration for the selected mechanic; replaces the whole object. Numeric example. Example: {"correct_answer":42}
     * @bodyParam is_active boolean Active flag. Example: true
     * @bodyParam timer boolean Timer flag. Example: false
     *
     * @responseFile 201 docs/responses/AdminTrainerController_store-201.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Validation error"
     *
     * @responseField data.mechanic_config object|array|null Mechanic configuration.
     * @responseField data.timer ?boolean Timer flag.
     * @responseField data.is_active ?boolean Active flag.
     */
    public function store(StoreTrainerRequest $request)
    {
        try {
            $trainer = $this->trainerRepository->create($request->validated());

            return (new TrainerResource($trainer))
                ->response()
                ->setStatusCode(201);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer store error', [
                'payload' => $request->validated(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Update trainer
     *
     * @group Admin Trainers
     *
     * @authenticated
     *
     * @urlParam trainer integer required  Example: 1
     *
     * @bodyParam type string Trainer mechanic. Example: numeric
     * @bodyParam mechanic_config object Configuration for the selected mechanic; replaces the whole object. Numeric example. Example: {"correct_answer":42}
     * @bodyParam is_active boolean Active flag. Example: true
     * @bodyParam timer boolean Timer flag. Example: false
     *
     * @responseFile 200 docs/responses/AdminTrainerController_update-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Validation error"
     * @response 404 scenario="Route-bound model not found"
     *
     * @responseField data.mechanic_config object|array|null Mechanic configuration.
     * @responseField data.timer ?boolean Timer flag.
     * @responseField data.is_active ?boolean Active flag.
     */
    public function update(UpdateTrainerRequest $request, Trainer $trainer)
    {
        try {
            $updated = $this->trainerRepository->update($trainer, $request->validated());

            return new TrainerResource($updated);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer update error', [
                'id' => $trainer->id,
                'payload' => $request->validated(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Delete trainer
     *
     * @group Admin Trainers
     *
     * @authenticated
     *
     * @urlParam trainer integer required  Example: 1
     *
     * @responseFile 200 docs/responses/AdminTrainerController_destroy-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Route-bound model not found"
     * @response 422 scenario="Referenced by session items"
     */
    public function destroy(Trainer $trainer)
    {
        try {
            if (! $this->trainerService->deleteIfUnused($trainer)) {
                return response()->json(['message' => 'Невозможно удалить — есть связанные сессии'], 422);
            }

            return response()->json(['message' => 'Deleted']);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer destroy error', [
                'id' => $trainer->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Toggle trainer active status
     *
     * @group Admin Trainers
     *
     * @authenticated
     *
     * @urlParam trainer integer required  Example: 1
     *
     * @responseFile 200 docs/responses/AdminTrainerController_toggleStatus-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Trainer not found"
     */
    public function toggleStatus(Trainer $trainer)
    {

        $this->trainerService->toggleStatus($trainer);

        return response()->json([
            'message' => $trainer->is_active
                ? 'Тренажер успешно активирован'
                : 'Тренажер успешно деактивирован',
            'is_active' => $trainer->is_active,
        ]);

    }

    /**
     * Admin: Trainer usage statistics
     *
     * @group Admin Trainers
     *
     * @authenticated
     *
     * @urlParam trainer integer required  Example: 1
     *
     * @responseFile 200 docs/responses/AdminTrainerController_getStats-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Trainer not found"
     */
    public function getStats(Trainer $trainer)
    {
        try {
            $userStats = $this->trainerService->statistics($trainer);

            return response()->json(['user_stats' => $userStats]);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Trainer stats error', [
                'trainer_id' => $trainer->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
