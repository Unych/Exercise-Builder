<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\TrainerSession;
use OpenApi\Attributes as OA;

class AdminUserController extends Controller
{

    #[OA\Get(
        path: "/api/admin/users",
        summary: "Admin: Get list of users",
        description: "Returns a paginated list of users with optional filters. Admin only.",
        tags: ["Admin Users"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "search",
        in: "query",
        required: false,
        description: "Search by name or email",
        schema: new OA\Schema(type: "string")
    )]
    #[OA\Parameter(
        name: "status",
        in: "query",
        required: false,
        description: "User status: active, inactive, blocked, all",
        schema: new OA\Schema(type: "string")
    )]
    #[OA\Parameter(
        name: "role",
        in: "query",
        required: false,
        description: "Filter by role: student/admin",
        schema: new OA\Schema(type: "string")
    )]
    #[OA\Response(
        response: 200,
        description: "List of users"
    )]
    #[OA\Response(response: 401, description: "Unauthorized")]
    #[OA\Response(response: 403, description: "Forbidden - admin only")]
    public function index(Request $request)
{
    $query = User::query();

    // Фильтрация по поиску
    if ($request->has('search')) {
        $search = $request->input('search');
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%");
        });
    }

    // Фильтрация по статусу
    if ($request->has('status') && $request->input('status') !== 'all') {
        switch ($request->input('status')) {
            case 'active':
                $query->where('is_active', true)->where('is_blocked', false);
                break;
            case 'inactive':
                $query->where('is_active', false);
                break;
            case 'blocked':
                $query->where('is_blocked', true);
                break;
        }
    }

    // Фильтрация по роли
    if ($request->has('role') && $request->input('role') !== 'all') {
        $query->where('role', $request->input('role'));
    }

    // Включаем статистику, если запрошено
    if ($request->has('include') && $request->input('include') === 'statistics') {
        $query->select([
            'users.*',
            'total_points',
            'correct_answers_count',
            'incorrect_answers_count',
            'total_trainings',
            'rating',
            'birthday',
            'class',
            'account_status',
            'created_at'
        ]);
    }

    $users = $query->paginate(10);

    // Добавляем фото пользователя и статистику
    foreach ($users as $key => $us) {

        // Общее количество заработанных очков
        $totalPoints = TrainerSession::where('user_id', $us->id)
            ->whereNotNull('completed_at')
            ->sum('points_earned');

        // Количество пройденных тренажеров
        $completedTrainers = TrainerSession::where('user_id', $us->id)
            ->whereNotNull('completed_at')
            ->distinct('trainer_id')
            ->count('trainer_id');

        $countTrainings = TrainerSession::where('user_id', $us->id)
            ->whereNotNull('completed_at')
            ->count('id');

        $totalTrainings = $countTrainings;

        $us->total_trainings = $totalTrainings;
        $us->total_points = $completedTrainers;
        $us->rating = ($totalPoints != 0 && $totalTrainings != 0) ? ($totalPoints / $totalTrainings) : 0;

        $us->photo = $us->photo ? asset('storage/photos/' . $us->photo) : null;
        $users[$key] = $us;
    }

    return response()->json($users);
}
}
