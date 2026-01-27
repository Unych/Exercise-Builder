<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use OpenApi\Attributes as OA;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Message;

class PasswordResetController extends Controller
{

    #[OA\Post(
        path: "/api/password/email",
        summary: "Send password reset email",
        description: "Sends a reset link to the user's email",
        tags: ["Authentication"]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["email"],
            properties: [
                new OA\Property(property: "email", type: "string", format: "email")
            ]
        )
    )]
    #[OA\Response(response: 200, description: "Reset link sent")]
    #[OA\Response(response: 422, description: "Validation error")]
    public function sendResetLink(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Генерация и отправка токена для сброса пароля
        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? response()->json(['message' => 'Ссылка для сброса пароля отправлена на ваш email'])
            : response()->json(['errors' => ['email' => ['Не удалось отправить ссылку для сброса пароля']]], 422);
    }

    #[OA\Post(
        path: "/api/password/reset",
        summary: "Reset password",
        description: "Resets the user's password using the reset token",
        tags: ["Authentication"]
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["email", "token", "password", "password_confirmation"],
            properties: [
                new OA\Property(property: "token", type: "string"),
                new OA\Property(property: "email", type: "string", format: "email"),
                new OA\Property(property: "password", type: "string", minLength: 8),
                new OA\Property(property: "password_confirmation", type: "string")
            ]
        )
    )]
    #[OA\Response(response: 200, description: "Password successfully reset")]
    #[OA\Response(response: 422, description: "Invalid token or validation error")]
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Сброс пароля пользователя
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => 'Пароль успешно сброшен'])
            : response()->json(['errors' => ['email' => ['Не удалось сбросить пароль']]], 422);
    }
}
