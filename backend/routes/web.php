<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Маршруты для сброса пароля
Route::get('/reset-password/{token}', function () {
    return redirect(env('SPA_URL', 'http://localhost:5173').'/reset-password'.request()->getQueryString());
})->middleware('guest')->name('password.reset');

// Для перенаправления всех остальных маршрутов на SPA
Route::fallback(function () {
    return redirect(env('SPA_URL', 'http://localhost:5173'));
});
