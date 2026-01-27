<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminTrainerChainStatisticsExportRequest;
use App\Http\Requests\Admin\AdminTrainerChainStatisticsRequest;
use App\Http\Resources\Admin\AdminTrainerChainStatisticsCollection;
use App\Services\Admin\AdminTrainerChainStatisticsService;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class AdminStatisticsController extends Controller
{
    public function __construct(
        private readonly AdminTrainerChainStatisticsService $service
    ) {}

    #[OA\Get(
        path: "/api/admin/statistics/trainer-chains",
        summary: "Get trainer chains statistics",
        tags: ["Admin Statistics"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "limit",
                in: "query",
                required: false,
                description: "Pagination limit",
                schema: new OA\Schema(type: "integer", minimum: 1, maximum: 50)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Trainer chains statistics",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/AdminTrainerChainStatisticsCollection"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error"
            ),
        ]
    )]
    public function trainerChains(AdminTrainerChainStatisticsRequest $request)
    {
        try {
            $items = $this->service->list($request->limit());

            return response()->json(
                new AdminTrainerChainStatisticsCollection($items)
            );

        } catch (\Throwable $e) {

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

    #[OA\Get(
        path: "/api/admin/statistics/trainer-chains/export",
        summary: "Export trainer chains statistics",
        description: "Exports trainer chains statistics as CSV or Excel file depending on the 'format' query parameter.",
        tags: ["Admin Statistics"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "format",
                in: "query",
                required: true,
                description: "Export file format",
                schema: new OA\Schema(
                    type: "string",
                    enum: ["csv", "excel"]
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "File download (CSV or Excel)",
                content: [
                    new OA\MediaType(
                        mediaType: "text/csv",
                        schema: new OA\Schema(
                            type: "string",
                            format: "binary"
                        )
                    ),
                    new OA\MediaType(
                        mediaType: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
                        schema: new OA\Schema(
                            type: "string",
                            format: "binary"
                        )
                    ),
                ]
            ),
            new OA\Response(
                response: 422,
                description: "Validation error"
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error"
            ),
        ]
    )]
    public function trainerChainsExport(AdminTrainerChainStatisticsExportRequest $request) {
        try {
            return $this->service->export($request->exportFormat());
        } catch (\Throwable $e) {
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
