<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\TrainerSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RankingController extends Controller
{
    /**
     * Получить информацию о рейтинге пользователя
     */
    public function getUserRanking()
    {
        $userId = Auth::id();
        
        // Получаем текущего пользователя
        $user = User::find($userId);
        
        if (!$user) {
            return response()->json(['message' => 'Пользователь не найден'], 404);
        }
        
        // Получаем общее количество пользователей
        $totalUsers = User::count();
        
        // Получаем место пользователя в рейтинге
        $userRank = DB::table('users')
            ->where('points', '>', $user->points)
            ->count() + 1; // +1 чтобы получить фактическую позицию
        
        // Рассчитываем процентиль (процент пользователей, которых текущий пользователь опережает)
        $percentile = $totalUsers > 1 
            ? round(($totalUsers - $userRank) / ($totalUsers - 1) * 100, 1) 
            : 100;
        
        // Получаем топ-10 пользователей
        $topUsers = User::select('id', 'name', 'points')
            ->orderByDesc('points')
            ->take(10)
            ->get();
        
        return response()->json([
            'user_points' => $user->points,
            'user_rank' => $userRank,
            'total_users' => $totalUsers,
            'percentile' => $percentile,
            'top_users' => $topUsers
        ]);
    }
} 