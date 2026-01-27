<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CheckUserStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user) {
            // Проверка, заблокирован ли пользователь
            if ($user->is_blocked) {
                return new JsonResponse([
                    'message' => 'Your account has been blocked. Reason: ' . ($user->blocked_reason ?: 'Not specified'),
                    'status' => 'blocked'
                ], 403);
            }

            // Проверка, активирован ли пользователь
            if (!$user->is_active) {
                return new JsonResponse([
                    'message' => 'Your account is not active. Please contact administrator.',
                    'status' => 'inactive'
                ], 403);
            }
        }

        return $next($request);
    }
}
