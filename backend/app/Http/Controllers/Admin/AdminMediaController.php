<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeleteMediaRequest;
use App\Http\Requests\Admin\UploadMediaRequest;
use App\Services\Admin\MediaService;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminMediaController extends Controller
{
    public function __construct(
        private readonly MediaService $mediaService,
    ) {}

    /**
     * Admin: Upload media file
     *
     * Uploads an image, audio, or video file to the server. Admin only.
     *
     * @group Admin Media
     *
     * @authenticated
     *
     * @bodyParam file file required Image, audio or video, up to 100 MB. Example: docs/examples/upload.png
     *
     * @responseFile 201 docs/responses/AdminMediaController_upload-201.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Validation error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function upload(UploadMediaRequest $request)
    {
        try {
            $path = $this->mediaService->upload($request->file('file'));

            return response()->json([
                'url' => asset('storage/'.$path),
                'path' => $path,
            ], 201);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Media upload error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Admin: Delete media file
     *
     * Missing files also return 200. Paths must match the existing public-storage path validation.
     *
     * @group Admin Media
     *
     * @authenticated
     *
     * @responseFile 200 docs/responses/AdminMediaController_delete-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Invalid path"
     */
    public function delete(DeleteMediaRequest $request)
    {
        try {
            $this->mediaService->delete($request->get('path'));

            return response()->json(['message' => 'File removed successfully']);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Media delete error', [
                'path' => $request->get('path'),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
