<?php

namespace App\Http\Controllers;

use App\Exceptions\AuthException;
use App\Http\Requests\User\LoginRequest;
use App\Http\Requests\User\RegisterRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Requests\User\UpdatePhotoRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: "/api/register",
        summary: "User registration",
        tags: ["Authentication"]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "email", "password", "password_confirmation", "grade_range_id"],
            properties: [
                new OA\Property(property: "name", type: "string"),
                new OA\Property(property: "email", type: "string", format: "email"),
                new OA\Property(property: "password", type: "string", minLength: 8),
                new OA\Property(property: "password_confirmation", type: "string"),
                new OA\Property(property: "grade_range_id", type: "integer"),
                new OA\Property(property: "birthday", type: "string", format: "date", nullable: true),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "User registered successfully",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "user", ref: "#/components/schemas/User"),
                new OA\Property(property: "token", type: "string"),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Validation error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function register(RegisterRequest $request)
    {
        try {
            $user = User::create([
                'name'           => $request->name,
                'email'          => $request->email,
                'password'       => Hash::make($request->password),
                'birthday'       => $request->birthday,
                'grade_range_id' => $request->grade_range_id,
                'role'           => User::ROLE_STUDENT,
                'is_active'      => true,
                'is_blocked'     => false,
            ]);

            $token = $user->createToken('API Token')->plainTextToken;

            return response()->json([
                'user'  => $user->load('gradeRange'),
                'token' => $token,
            ], 201);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Register error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/login",
        summary: "User login",
        tags: ["Authentication"]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["email", "password"],
            properties: [
                new OA\Property(property: "email", type: "string", format: "email"),
                new OA\Property(property: "password", type: "string"),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Login successful",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "user", ref: "#/components/schemas/User"),
                new OA\Property(property: "token", type: "string"),
            ]
        )
    )]
    #[OA\Response(response: 401, description: "Invalid credentials")]
    #[OA\Response(response: 403, description: "User blocked or inactive")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function login(LoginRequest $request)
    {
        try {
            if (!Auth::attempt($request->only('email', 'password'))) {
                throw new AuthException('Invalid credentials');
            }

            $user = Auth::user();

            if ($user->is_blocked) {
                throw new AuthException(
                    'User is blocked' . ($user->block_reason ? ': ' . $user->block_reason : '')
                );
            }

            if (!$user->is_active) {
                throw new AuthException('User is inactive');
            }

            $user->update([
                'last_login_at' => now(),
            ]);

            return response()->json([
                'user'  => $user->load('gradeRange'),
                'token' => $user->createToken('API Token')->plainTextToken,
            ]);

        } catch (AuthException $e) {
            Log::warning('auth.login.failed', [
                'email' => $request->email,
                'ip'    => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => $e->getMessage()], 403);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Login system error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }


    #[OA\Get(
        path: "/api/user",
        summary: "Get current user",
        tags: ["User General"]
    )]
    #[OA\Security([["bearerAuth" => []]])]
    #[OA\Response(
        response: 200,
        description: "Current user",
        content: new OA\JsonContent(ref: "#/components/schemas/User")
    )]
    #[OA\Response(response: 401, description: "Unauthenticated")]
    public function getUser()
    {
        return response()->json(
            Auth::user()->load('gradeRange')
        );
    }

    #[OA\Post(
        path: "/api/logout",
        summary: "Logout",
        tags: ["User General"]
    )]
    #[OA\Security([["bearerAuth" => []]])]
    #[OA\Response(
        response: 200,
        description: "Logged out successfully",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Logged out")
            ]
        )
    )]
    public function logout()
    {
        $token = request()->user()?->currentAccessToken();

        if ($token) {
            $token->delete();
        }

        return response()->json(['message' => 'Logged out'], 200);
    }


    #[OA\Put(
        path: "/api/user/profile",
        summary: "Update user profile",
        tags: ["User General"]
    )]
    #[OA\Security([["bearerAuth" => []]])]
    #[OA\Response(
        response: 200,
        description: "Profile updated successfully",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string"),
                new OA\Property(property: "user", ref: "#/components/schemas/User"),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Validation error")]
    #[OA\Response(response: 500, description: "Internal server error")]
    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $user = auth()->user();

            if ($request->filled('current_password')) {
                if (!Hash::check($request->current_password, $user->password)) {
                    return response()->json(['message' => 'Current password is incorrect'], 422);
                }
            }

            $user->update([
                'name'           => $request->name,
                'email'          => $request->email,
                'birthday'       => $request->birthday,
                'grade_range_id' => $request->grade_range_id,
                'password'       => $request->filled('new_password')
                    ? Hash::make($request->new_password)
                    : $user->password,
            ]);

            return response()->json([
                'message' => 'Profile updated successfully',
                'user'    => $user->load('gradeRange'),
            ]);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Update profile error', [
                'user_id' => auth()->id(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }

    #[OA\Post(
        path: "/api/user/photo",
        summary: "Upload user profile photo",
        tags: ["User General"]
    )]
    #[OA\Security([["bearerAuth" => []]])]
    #[OA\Response(
        response: 200,
        description: "Photo updated successfully"
    )]
    #[OA\Response(response: 422, description: "Validation error")]
    #[OA\Response(response: 500, description: "Storage error")]
    public function updatePhoto(UpdatePhotoRequest $request)
    {
        try {
            $user = auth()->user();

            if ($user->photo) {
                Storage::disk('public')->delete('photos/' . $user->photo);
            }

            $file = $request->file('photo');
            $filename = uniqid('', true) . '.' . $file->getClientOriginalExtension();
            $file->storeAs('photos', $filename, 'public');

            $user->update([
                'photo' => $filename,
            ]);

            return response()->json([
                'message'    => 'Photo updated successfully',
                'photo_path' => url('/storage/photos/' . $filename),
            ]);

        } catch (\Throwable $e) {
            Log::channel('handler_error')->error('Update photo error', [
                'user_id' => auth()->id(),
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Internal server error'], 500);
        }
    }
}
