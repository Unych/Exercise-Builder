<?php

namespace App\Http\Controllers;

use App\Exceptions\AuthException;
use App\Http\Requests\User\LoginRequest;
use App\Http\Requests\User\RegisterRequest;
use App\Http\Requests\User\UpdatePhotoRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Resources\AuthResource;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * User registration
     *
     * Registration always creates a student; supplied role is ignored.
     *
     * @group Authentication
     *
     * @unauthenticated
     *
     * @responseFile 201 docs/responses/AuthController_register-201.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 422 scenario="Validation error"
     * @response 429 scenario="Too many requests"
     *
     * @bodyParam password string required At least 8 characters. Example: DemoPassword123!
     * @bodyParam birthday string Birth date; nullable. Example: 2010-01-01
     * @bodyParam password_confirmation string required Must match password. Example: DemoPassword123!
     * @bodyParam grade_range_id integer required Existing grade range ID. Example: 1
     *
     * @responseField user.blocked_by ?integer Blocking administrator ID.
     * @responseField user.grade_range_id ?integer Grade range ID.
     * @responseField user.grade_range ?object Loaded grade range, or null.
     */
    public function register(RegisterRequest $request)
    {
        try {
            return response()->json(new AuthResource($this->authService->register($request->all())), 201);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Register error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * User login
     *
     * @group Authentication
     *
     * @unauthenticated
     *
     * @responseFile 200 docs/responses/AuthController_login-200.json
     *
     * @response 500 {"message":"Internal server error"}
     *
     * @responseFile 403 docs/responses/AuthController_login-403.json
     *
     * @response 429 scenario="Too many requests"
     * @response 422 scenario="Validation error"
     *
     * @responseField user.blocked_by ?integer Blocking administrator ID.
     * @responseField user.grade_range_id ?integer Grade range ID.
     * @responseField user.grade_range ?object Loaded grade range, or null.
     */
    public function login(LoginRequest $request)
    {
        try {
            return response()->json(new AuthResource($this->authService->login($request->only('email', 'password'))));

        } catch (AuthException $e) {
            Log::warning('auth.login.failed', [
                'email' => $request->email,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => $e->getMessage()], 403);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Login system error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Get current user
     *
     * @group User General
     *
     * @authenticated
     *
     * @responseFile 200 docs/responses/AuthController_getUser-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     *
     * @responseFile 403 docs/responses/AuthController_getUser-403.json
     *
     * @responseField blocked_by ?integer Blocking administrator ID.
     * @responseField grade_range_id ?integer Grade range ID.
     * @responseField grade_range ?object Loaded grade range, or null.
     */
    public function getUser()
    {
        return response()->json(
            new UserResource(Auth::user()->load('gradeRange'))
        );
    }

    /**
     * Logout
     *
     * Revokes the current Sanctum personal access token.
     *
     * @group User General
     *
     * @authenticated
     *
     * @responseFile 200 docs/responses/AuthController_logout-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     */
    public function logout()
    {
        $this->authService->logout(request()->user());

        return response()->json(['message' => 'Logged out'], 200);
    }

    /**
     * Update user profile
     *
     * @group User General
     *
     * @authenticated
     *
     * @responseFile 200 docs/responses/AuthController_updateProfile-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Validation error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     *
     * @bodyParam new_password string At least 8 characters; nullable. Example: DemoPassword123!
     * @bodyParam birthday string Birth date; nullable. Example: 2010-01-01
     * @bodyParam new_password_confirmation string Required when changing the password; must match new_password. Example: DemoPassword123!
     * @bodyParam grade_range_id integer Existing grade range ID; nullable. Example: 1
     *
     * @responseField user.blocked_by ?integer Blocking administrator ID.
     * @responseField user.grade_range_id ?integer Grade range ID.
     * @responseField user.grade_range ?object Loaded grade range, or null.
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $user = auth()->user();
            if (! $this->authService->updateProfile($user, $request->all(), $request->filled('current_password'))) {
                return response()->json(['message' => 'Current password is incorrect'], 422);
            }

            return response()->json([
                'message' => 'Profile updated successfully',
                'user' => new UserResource($user->load('gradeRange')),
            ]);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Update profile error', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    /**
     * Upload user profile photo
     *
     * @group User General
     *
     * @authenticated
     *
     * @bodyParam photo file required Profile image, up to 2 MB. Example: docs/examples/upload.png
     *
     * @responseFile 200 docs/responses/AuthController_updatePhoto-200.json
     *
     * @response 500 {"message":"Internal server error"}
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Validation error"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 429 scenario="Too many requests"
     */
    public function updatePhoto(UpdatePhotoRequest $request)
    {
        try {
            $filename = $this->authService->updatePhoto(auth()->user(), $request->file('photo'));

            return response()->json([
                'message' => 'Photo updated successfully',
                'photo_path' => url('/storage/photos/'.$filename),
            ]);

        } catch (Throwable $e) {
            Log::channel('handler_error')->error('Update photo error', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
