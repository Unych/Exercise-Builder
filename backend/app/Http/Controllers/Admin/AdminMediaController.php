<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteMediaRequest;
use App\Http\Requests\Admin\UploadMediaRequest;
use App\Services\Admin\MediaService;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class AdminMediaController extends Controller
{
    private MediaService $service;

    public function __construct(MediaService $service)
    {
        $this->service = $service;
    }

    #[OA\Post(
        path: "/api/admin/media/upload",
        summary: "Admin: Upload media file",
        description: "Uploads an image, audio, or video file to the server. Admin only.",
        tags: ["Admin Media"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: "multipart/form-data",
            schema: new OA\Schema(
                type: "object",
                required: ["file"],
                properties: [
                    new OA\Property(
                        property: "file",
                        description: "Uploaded media file",
                        type: "string",
                        format: "binary"
                    )
                ]
            )
        )
    )]
    #[OA\Response(
        response: 201,
        description: "File uploaded successfully",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "url", type: "string", description: "Public URL to the uploaded file"),
                new OA\Property(property: "path", type: "string", description: "Internal storage path")
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Validation error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function upload(UploadMediaRequest $request)
    {
        try {
            $path = $this->service->upload($request->file('file'));

            return response()->json([
                'url'  => asset('storage/' . $path),
                'path' => $path,
            ], 201);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Media upload error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Delete(
        path: "/api/admin/media/delete",
        summary: "Admin: Delete media file",
        description: "Removes a previously uploaded file. Admin only.",
        tags: ["Admin Media"],
        security: [["bearerAuth" => []]]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "path",
                    type: "string",
                    description: "Storage path of the file to delete"
                )
            ],
            required: ["path"]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "File removed successfully",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string")
            ]
        )
    )]
    #[OA\Response(response: 404, description: "File not found")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function delete(DeleteMediaRequest $request)
    {
        try {
            $this->service->delete($request->get('path'));

            return response()->json(['message' => 'File removed successfully']);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Media delete error', [
                'path'  => $request->get('path'),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
