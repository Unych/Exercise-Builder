<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecommendationRequest;
use App\Http\Resources\Admin\RecommendationCollection;
use App\Http\Resources\RecommendationResource;
use App\Models\Recommendation;
use App\Repositories\RecommendationRepository;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminRecommendationController extends Controller
{
    public function __construct(
        private readonly RecommendationRepository $recommendationRepository,
    ) {}

    /**
     * Admin: List recommendations
     *
     * Returns paginated list of all recommendations. Admin only.
     *
     * @group Admin Recommendations
     *
     * @authenticated
     *
     * @queryParam page integer Minimum: 1. Example: 1
     *
     * @responseFile 200 docs/responses/AdminRecommendationController_index-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function index()
    {
        try {
            return response()->json(new RecommendationCollection($this->recommendationRepository->paginate()));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Recommendations index error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Get recommendation by ID
     *
     * @group Admin Recommendations
     *
     * @authenticated
     *
     * @urlParam recommendation integer required Recommendation ID Example: 1
     *
     * @responseFile 200 docs/responses/AdminRecommendationController_show-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function show($id)
    {
        try {
            return response()->json(new RecommendationResource(
                $this->recommendationRepository->findOrFail($id)
            ));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Recommendation show error', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Create recommendation
     *
     * @group Admin Recommendations
     *
     * @authenticated
     *
     * @responseFile 201 docs/responses/AdminRecommendationController_store-201.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Validation error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function store(RecommendationRequest $request)
    {
        try {
            $recommendation = $this->recommendationRepository->create($request->validated());

            return (new RecommendationResource($recommendation))
                ->response()
                ->setStatusCode(201);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Recommendation store error', [
                'payload' => $request->validated(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Update recommendation
     *
     * @group Admin Recommendations
     *
     * @authenticated
     *
     * @urlParam recommendation integer required  Example: 1
     *
     * @responseFile 200 docs/responses/AdminRecommendationController_update-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 404 scenario="Not found"
     * @response 422 scenario="Validation error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function update(RecommendationRequest $request, Recommendation $recommendation)
    {
        try {
            $updated = $this->recommendationRepository->update($recommendation, $request->validated());

            return new RecommendationResource($updated);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Recommendation update error', [
                'id' => $recommendation->id,
                'payload' => $request->validated(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Delete recommendation
     *
     * @group Admin Recommendations
     *
     * @authenticated
     *
     * @urlParam recommendation integer required  Example: 1
     *
     * @responseFile 200 docs/responses/AdminRecommendationController_destroy-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 404 scenario="Not found"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function destroy(Recommendation $recommendation)
    {
        try {
            $this->recommendationRepository->delete($recommendation);

            return response()->json(['message' => 'Deleted']);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Recommendation destroy error', [
                'id' => $recommendation->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
