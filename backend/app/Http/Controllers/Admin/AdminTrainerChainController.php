<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainerChainRequest;
use App\Http\Resources\Admin\TrainerChainCollection;
use App\Http\Resources\Admin\TrainerChainResource;
use App\Models\TrainerChain;
use App\Repositories\TrainerChainRepository;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminTrainerChainController extends Controller
{
    public function __construct(
        private readonly TrainerChainRepository $trainerChainRepository,
    ) {}

    /**
     * Admin: List trainer chains
     *
     * 20 records per page; grade and limit are not applied.
     *
     * @group Admin Trainer Chains
     *
     * @authenticated
     *
     * @queryParam page integer Minimum: 1. Example: 1
     *
     * @responseFile 200 docs/responses/AdminTrainerChainController_index-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     *
     * @responseField data.is_active ?boolean Active flag.
     */
    public function index()
    {
        try {
            $items = $this->trainerChainRepository->paginateForAdmin();

            return response()->json(new TrainerChainCollection($items));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chains list error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Get trainer chain details
     *
     * @group Admin Trainer Chains
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required  Example: 1
     *
     * @responseFile 200 docs/responses/AdminTrainerChainController_show-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     *
     * @responseField is_active ?boolean Active flag.
     */
    public function show(int $trainerChain)
    {
        try {
            $item = $this->trainerChainRepository->findForAdminOrFail($trainerChain);

            return response()->json(new TrainerChainResource($item));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chain show error', [
                'id' => $trainerChain,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Create trainer chain
     *
     * @group Admin Trainer Chains
     *
     * @authenticated
     *
     * @bodyParam trainers integer[] required Ordered trainer IDs; at least one. Example: [1]
     * @bodyParam recommendation_ids object required Recommendations for attempts 1, 2 and 3. Example: {"1":[1],"2":[2],"3":[3]}
     * @bodyParam recommendation_ids.1 integer[] required At least one recommendation. Example: [1]
     * @bodyParam recommendation_ids.2 integer[] required At least one recommendation. Example: [2]
     * @bodyParam recommendation_ids.3 integer[] required At least one recommendation. Example: [3]
     * @bodyParam is_active boolean Active flag. Example: true
     *
     * @responseFile 201 docs/responses/AdminTrainerChainController_store-201.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Validation error"
     *
     * @responseField is_active ?boolean Active flag.
     */
    public function store(TrainerChainRequest $request)
    {
        try {
            $chain = $this->trainerChainRepository->create($request->validated());

            return response()->json(new TrainerChainResource($chain), 201);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chain store error', [
                'payload' => $request->validated(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Update trainer chain
     *
     * @group Admin Trainer Chains
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required  Example: 1
     *
     * @bodyParam trainers integer[] required Ordered trainer IDs; at least one. Example: [1]
     * @bodyParam recommendation_ids object required Recommendations for attempts 1, 2 and 3. Example: {"1":[1],"2":[2],"3":[3]}
     * @bodyParam recommendation_ids.1 integer[] required At least one recommendation. Example: [1]
     * @bodyParam recommendation_ids.2 integer[] required At least one recommendation. Example: [2]
     * @bodyParam recommendation_ids.3 integer[] required At least one recommendation. Example: [3]
     * @bodyParam is_active boolean Active flag. Example: true
     *
     * @responseFile 200 docs/responses/AdminTrainerChainController_update-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Validation error"
     * @response 404 scenario="Route-bound model not found"
     *
     * @responseField is_active ?boolean Active flag.
     */
    public function update(TrainerChainRequest $request, TrainerChain $trainerChain)
    {
        try {
            $chain = $this->trainerChainRepository->update($trainerChain, $request->validated());

            return response()->json(new TrainerChainResource($chain));

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chain update error', [
                'id' => $trainerChain->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Delete trainer chain
     *
     * @group Admin Trainer Chains
     *
     * @authenticated
     *
     * @urlParam trainerChain integer required  Example: 1
     *
     * @responseFile 200 docs/responses/AdminTrainerChainController_destroy-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 500 {"message":"Internal server error"}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Route-bound model not found"
     */
    public function destroy(TrainerChain $trainerChain)
    {
        try {
            $id = $trainerChain->id;

            $this->trainerChainRepository->delete($trainerChain);

            return response()->json([
                'message' => 'Trainer chain deleted successfully',
                'id' => $id,
            ]);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Admin trainer chain delete error', [
                'id' => $trainerChain->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
