<?php

namespace App\Http\Controllers;

use App\Services\PasswordResetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

class PasswordResetController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwordResetService,
    ) {}

    /**
     * Send password reset email
     *
     * Neutral response for existing and unknown emails; success does not prove delivery.
     *
     * @group Authentication
     *
     * @unauthenticated
     *
     * @bodyParam email string required  Example: example
     *
     * @responseFile 200 docs/responses/PasswordResetController_sendResetLink-200.json
     *
     * @response 422 scenario="Validation or reset failure"
     * @response 429 scenario="Too many requests"
     */
    public function sendResetLink(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $status = $this->passwordResetService->sendResetLink($request->only('email'));

        Log::info('auth.password.reset_link_requested', [
            'email' => $request->input('email'),
            'ip' => $request->ip(),
            'status' => $status,
        ]);

        return response()->json([
            'message' => 'Если такой email зарегистрирован, мы отправили на него ссылку для сброса пароля.',
        ]);
    }

    /**
     * Reset password
     *
     * Resets the password and revokes all personal access tokens.
     *
     * @group Authentication
     *
     * @unauthenticated
     *
     * @bodyParam token string required  Example: example
     * @bodyParam email string required  Example: example
     * @bodyParam password string required  Example: example
     * @bodyParam password_confirmation string required  Example: example
     *
     * @responseFile 200 docs/responses/PasswordResetController_resetPassword-200.json
     *
     * @response 422 scenario="Validation or reset failure"
     * @response 429 scenario="Too many requests"
     */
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

        $status = $this->passwordResetService->reset($request->only('email', 'password', 'password_confirmation', 'token'));

        if ($status === Password::PASSWORD_RESET) {
            Log::info('auth.password.reset_success', [
                'email' => $request->input('email'),
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Пароль успешно сброшен']);
        }

        Log::warning('auth.password.reset_failed', [
            'email' => $request->input('email'),
            'ip' => $request->ip(),
            'status' => $status,
        ]);

        return response()->json(['errors' => ['email' => ['Не удалось сбросить пароль']]], 422);
    }
}
