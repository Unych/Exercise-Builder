<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportTrainerChainStatisticsRequest;
use App\Http\Requests\Admin\TrainerChainStatisticsRequest;
use App\Http\Resources\Admin\AdminTrainerChainStatisticsCollection;
use App\Repositories\TrainerChainSessionRepository;
use App\Services\Admin\TrainerChainStatisticsService;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminStatisticsController extends Controller
{
    public function __construct(
        private readonly TrainerChainSessionRepository $trainerChainSessionRepository,
        private readonly TrainerChainStatisticsService $trainerChainStatisticsService,
    ) {}

    /**
     * Get trainer chains statistics
     *
     * No date, user or chain filters are applied. API duration is seconds; export duration is minutes.
     *
     * @group Admin Statistics
     *
     * @authenticated
     *
     * @queryParam limit integer Pagination limit Minimum: 1. Maximum: 50. Example: 10
     * @queryParam page integer Minimum: 1. Example: 1
     *
     * @responseField data.student_name ?string Student name, or null when the user was deleted.
     * @responseField data.chain_name ?string Chain name, or null when the chain was deleted.
     * @responseField data.grade_range ?string Grade range label, or null.
     * @responseField data.finished_at ?string Finish date, or null.
     *
     * @responseFile 200 docs/responses/AdminStatisticsController_trainerChains-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Invalid limit (1–50)"
     */
    public function trainerChains(TrainerChainStatisticsRequest $request)
    {
        try {
            $items = $this->trainerChainSessionRepository->paginateStatistics($request->perPage());

            return response()->json(
                new AdminTrainerChainStatisticsCollection($items)
            );

        } catch (Throwable $e) {

            Log::channel('handler_error')->error(
                'Admin trainer chain statistics error',
                [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            );

            return response()->json(
                ['message' => 'Internal server error'],
                500
            );
        }
    }

    /**
     * Export trainer chains statistics
     *
     * No date, user or chain filters are applied. API duration is seconds; export duration is minutes.
     *
     * @group Admin Statistics
     *
     * @authenticated
     *
     * @queryParam format string required Export file format Allowed: csv, excel. Example: csv
     *
     * @response 200 <<binary>> CSV or XLSX download
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Validation error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function trainerChainsExport(ExportTrainerChainStatisticsRequest $request)
    {
        try {
            return $this->trainerChainStatisticsService->export($request->exportFormat());
        } catch (Throwable $e) {
            Log::channel('handler_error')->error(
                'Admin trainer chain statistics export error',
                [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]
            );

            return response()->json(
                ['message' => 'Internal server error'],
                500
            );
        }
    }
}
