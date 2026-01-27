<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CorsMiddleware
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
        // Для OPTIONS запросов сразу возвращаем 204 без CORS заголовков
        // Заголовки добавляются на уровне Nginx
        if ($request->isMethod('OPTIONS')) {
            return response('', 204);
        }

        // Для всех остальных запросов просто пропускаем выполнение
        // Все CORS заголовки добавляются на уровне Nginx
        $response = $next($request);
        
        // Убеждаемся, что нет дублирования CORS заголовков
        // Удаляем заголовки CORS, если они были добавлены Laravel
        $response->headers->remove('Access-Control-Allow-Origin');
        $response->headers->remove('Access-Control-Allow-Methods');
        $response->headers->remove('Access-Control-Allow-Headers');
        $response->headers->remove('Access-Control-Allow-Credentials');
        $response->headers->remove('Access-Control-Expose-Headers');
        
        return $response;
    }
} 