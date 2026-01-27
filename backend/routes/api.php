<?php

use App\Http\Controllers\Admin\AdminMediaController;
use App\Http\Controllers\Admin\AdminRecommendationController;
use App\Http\Controllers\Admin\AdminStatisticsController;
use App\Http\Controllers\Admin\AdminTrainerChainController;
use App\Http\Controllers\Admin\AdminTrainerController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\User\TrainerController;

// Маршруты для аутентификации
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Восстановление пароля
Route::post('password/email', [PasswordResetController::class, 'sendResetLink']);
Route::post('password/reset', [PasswordResetController::class, 'resetPassword']);

// Маршруты для юзеров
Route::middleware(['auth:sanctum', 'user.status'])->group(function () {

    // Общие маршруты для юзеров
    Route::get('/user', [AuthController::class, 'getUser']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);
    Route::post('/user/photo', [AuthController::class, 'updatePhoto']);
    // Маршруты для тренажеров
    Route::get('/trainers', [TrainerController::class, 'index']);
    Route::get('/trainers/{trainer}', [TrainerController::class, 'show']);
    Route::get('/trainers/{trainer}/intro', [TrainerController::class, 'intro']);
    // Маршруты для цепочек
    Route::get('/trainer-chains', [TrainerController::class, 'chains']);
    Route::get('/trainer-chains/{trainerChain}', [TrainerController::class, 'chainShow']);
    // Маршруты для рекомендаций
    Route::get('/recommendation/{recommendation}', [TrainerController::class, 'recommendationById']);
    // Маршруты для ответа на тренажер
    Route::post('/trainers/{trainer}/submit', [TrainerController::class, 'submit']);
    // Маршруты для сессий
    Route::post('/trainer-chains/{trainerChain}/start-session', [TrainerController::class, 'startChainSession']);
    Route::post('/trainer-chains/{trainerChain}/sessions/{sessionToken}/start-item/{trainer}', [TrainerController::class, 'startChainSessionItem']);
    Route::post('/trainer-chains/{trainerChain}/sessions/{sessionToken}/finish-item/{trainer}', [TrainerController::class, 'finishChainSessionItem']);
    Route::post('/trainer-chains/{trainerChain}/sessions/{sessionToken}/finish', [TrainerController::class, 'finishChainSession']);
    Route::get('/trainer-chains/{trainerChain}/active-session', [TrainerController::class, 'activeChainSession']);
    Route::get('/trainer-chains/{trainerChain}/results', [TrainerController::class, 'results']);
    // Маршруты для статистики пользователя
    Route::get('/user/trainers/statistics', [TrainerController::class, 'userHistory']);
});


 // Маршруты для администраторов
 Route::middleware(['auth:sanctum','role:admin'])->prefix('admin')->group(function () {
    // Управление пользователями
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::get('/users/{id}', [UserManagementController::class, 'show']);
    Route::put('/users/{id}', [UserManagementController::class, 'update']);
    Route::delete('/users/{id}', [UserManagementController::class, 'destroy']);
    Route::post('/users/{id}/block', [UserManagementController::class, 'toggleBlock']);
    Route::post('/users/{id}/activate', [UserManagementController::class, 'toggleActive']);
    Route::post('/users/bulk-block', [UserManagementController::class, 'bulkBlock']);
    // Управление тренажерами
    Route::get('/trainers', [AdminTrainerController::class, 'index']);
    Route::get('/trainers/{trainer}', [AdminTrainerController::class, 'show']);
    Route::post('/trainers', [AdminTrainerController::class, 'store']);
    Route::put('/trainers/{trainer}', [AdminTrainerController::class, 'update']);
    Route::delete('/trainers/{trainer}', [AdminTrainerController::class, 'destroy']);
    Route::post('/trainers/{trainer}/toggle', [AdminTrainerController::class, 'toggleStatus']);
    Route::get('/trainers/{trainer}/stats', [AdminTrainerController::class, 'getStats']);
     // Цепочки тренажеров
    Route::get('/trainer-chains', [AdminTrainerChainController::class, 'index']);
    Route::get('/trainer-chains/{trainerChain}', [AdminTrainerChainController::class, 'show']);
    Route::post('/trainer-chains', [AdminTrainerChainController::class, 'store']);
    Route::put('/trainer-chains/{trainerChain}', [AdminTrainerChainController::class, 'update']);
    Route::delete('/trainer-chains/{trainerChain}', [AdminTrainerChainController::class, 'destroy']);
    // Загрузка и удаление медиафайлов
    Route::post('/media/upload', [AdminMediaController::class, 'upload']);
    Route::delete('/media/delete', [AdminMediaController::class, 'delete']);
    // Статистика
     Route::get('/statistics/trainer-chains', [AdminStatisticsController::class, 'trainerChains']);
     Route::get('/statistics/trainer-chains/export', [AdminStatisticsController::class, 'trainerChainsExport']);
     // Рекомендации
    Route::get('/recommendations', [AdminRecommendationController::class, 'index']);
    Route::get('/recommendations/{recommendation}', [AdminRecommendationController::class, 'show']);
    Route::post('/recommendations', [AdminRecommendationController::class, 'store']);
    Route::put('/recommendations/{recommendation}', [AdminRecommendationController::class, 'update']);
    Route::delete('/recommendations/{recommendation}', [AdminRecommendationController::class, 'destroy']);
 });
