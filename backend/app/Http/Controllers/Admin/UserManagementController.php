<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    #[OA\Get(
        path: "/api/admin/users",
        summary: "Admin: Get list of users",
        description: "Returns a paginated list of users with optional filters. Admin only.",
        tags: ["Admin Users"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "page",
        in: "query",
        required: false,
        schema: new OA\Schema(type: "integer", minimum: 1)
    )]
    #[OA\Parameter(
        name: "perPage",
        in: "query",
        required: false,
        schema: new OA\Schema(type: "integer", minimum: 1, maximum: 100)
    )]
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
        description: "active | inactive | blocked | all",
        schema: new OA\Schema(type: "string", enum: ["active", "inactive", "blocked", "all"])
    )]
    #[OA\Parameter(
        name: "role",
        in: "query",
        required: false,
        description: "admin | student | all",
        schema: new OA\Schema(type: "string", enum: ["admin", "student", "all"])
    )]
    #[OA\Response(response: 200, description: "Paginated list of users")]
    #[OA\Response(response: 401, description: "Unauthorized")]
    #[OA\Response(response: 403, description: "Forbidden — admin only")]
    public function index(Request $request)
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('perPage', 10);
        $search = $request->input('search', '');
        $status = $request->input('status', 'all');
        $role = $request->input('role', 'all');

        $query = User::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status !== 'all') {
            if ($status === 'active') {
                $query->where('is_active', true)
                      ->where('is_blocked', false);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($status === 'blocked') {
                $query->where('is_blocked', true);
            }
        }

        if ($role !== 'all') {
            $query->where('role', $role);
        }

        $query->orderBy('role', 'asc');
        $query->orderBy('id', 'asc');
        $users = $query->paginate($perPage);

        foreach ($users as $user) {
            $user->photo = $user->photo ? asset('storage/photos/' . $user->photo) : null;
        }

        return response()->json($users);
    }

    #[OA\Get(
        path: "/api/admin/users/{id}",
        summary: "Admin: Get user by ID",
        tags: ["Admin Users"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(response: 200, description: "User data")]
    #[OA\Response(response: 404, description: "User not found")]
    public function show($id)
    {
        $user = User::findOrFail($id);
        $user->photo = $user->photo ? asset('storage/photos/' . $user->photo) : null;
        return response()->json($user);
    }

    #[OA\Put(
        path: "/api/admin/users/{id}",
        summary: "Admin: Update user",
        tags: ["Admin Users"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "id",
        required: true,
        in: "path",
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "name", type: "string"),
                new OA\Property(property: "email", type: "string", format: "email"),
                new OA\Property(property: "role", type: "string", enum: ["admin", "student"]),
                new OA\Property(property: "is_active", type: "boolean"),
                new OA\Property(property: "is_blocked", type: "boolean"),
                new OA\Property(property: "block_reason", type: "string", nullable: true),
                new OA\Property(property: "password", type: "string", nullable: true, minLength: 8),
                new OA\Property(property: "birthday", type: "string", format: "date", nullable: true),
                new OA\Property(property: "grade_range_id", type: "integer", nullable: true),
            ]
        )
    )]
    #[OA\Response(response: 200, description: "User updated successfully")]
    #[OA\Response(response: 422, description: "Validation error")]
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'email'          => 'required|string|email|max:255|unique:users,email,' . $id,
            'role'           => 'required|in:admin,student',
            'is_active'      => 'nullable|boolean',
            'is_blocked'     => 'nullable|boolean',
            'block_reason'   => 'nullable|string|max:500',
            'password'       => 'nullable|string|min:8',
            'birthday'       => 'nullable|date',
            'grade_range_id' => 'nullable|exists:grade_ranges,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::findOrFail($id);

        $previousRole         = $user->role;
        $user->name           = $request->input('name');
        $user->email          = $request->input('email');
        $user->role           = $request->input('role');
        $user->birthday       = $request->input('birthday');
        $user->grade_range_id = $request->input('grade_range_id');

        if ($previousRole !== $user->role) {
            Log::info('admin.user.role_change', [
                'admin_id'  => auth()->id(),
                'target_id' => $user->id,
                'from'      => $previousRole,
                'to'        => $user->role,
            ]);
        }

        if ($request->has('is_active')) {
            $user->is_active = (bool) $request->input('is_active');
        }

        if ($request->has('is_blocked')) {
            $becameBlocked    = (bool) $request->input('is_blocked');
            $user->is_blocked = $becameBlocked;

            if ($becameBlocked) {
                $user->block_reason = $request->input('block_reason');
                $user->blocked_at   = $user->blocked_at ?? now();
                $user->blocked_by   = $user->blocked_by ?? auth()->id();
            } else {
                $user->block_reason = null;
                $user->blocked_at   = null;
                $user->blocked_by   = null;
            }
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($request->input('password'));
        }

        $user->save();

        return response()->json(['message' => 'User updated successfully', 'user' => $user]);
    }

    #[OA\Delete(
        path: "/api/admin/users/{id}",
        summary: "Admin: Delete user",
        tags: ["Admin Users"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\Response(response: 200, description: "User deleted")]
    #[OA\Response(response: 403, description: "Cannot delete admin user")]
    #[OA\Response(response: 404, description: "Not found")]
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->role === 'admin') {
            return response()->json([
                'message' => 'Cannot delete admin user'
            ], 403);
        }

        Log::info('admin.user.delete', [
            'admin_id'    => auth()->id(),
            'target_id'   => $user->id,
            'target_role' => $user->role,
        ]);

        $user->delete();

        return response()->json([
            'message' => 'User successfully deleted'
        ]);
    }

    #[OA\Post(
        path: "/api/admin/users/{id}/block",
        summary: "Admin: Block or unblock user",
        tags: ["Admin Users"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer")
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "is_blocked", type: "boolean"),
                new OA\Property(property: "reason", type: "string", nullable: true),
            ]
        )
    )]
    #[OA\Response(response: 200, description: "User updated")]
    #[OA\Response(response: 422, description: "Validation error")]
    public function toggleBlock(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'is_blocked' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $isBlocked = $request->input('is_blocked');

        $user->is_blocked = $isBlocked;

        if ($isBlocked) {
            $user->block_reason = $request->input('reason');
            $user->blocked_at = now();
            $user->blocked_by = auth()->id();
        } else {
            $user->block_reason = null;
            $user->blocked_at = null;
            $user->blocked_by = null;
        }

        $user->save();

        Log::info($isBlocked ? 'admin.user.block' : 'admin.user.unblock', [
            'admin_id'  => auth()->id(),
            'target_id' => $user->id,
            'reason'    => $isBlocked ? $request->input('reason') : null,
        ]);

        return response()->json([
            'message' => $isBlocked ? 'User has been blocked' : 'User has been unblocked',
            'user' => $user
        ]);
    }

    #[OA\Post(
        path: "/api/admin/users/{id}/activate",
        summary: "Admin: Activate or deactivate user",
        description: "Allows an administrator to activate or deactivate a user account.",
        tags: ["Admin Users"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        schema: new OA\Schema(type: "integer"),
        description: "User ID"
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "is_active",
                    type: "boolean",
                    description: "Set true to activate, false to deactivate"
                ),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "User activation status updated",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string"),
                new OA\Property(property: "user", type: "object"),
            ]
        )
    )]
    #[OA\Response(response: 422, description: "Validation error")]
    #[OA\Response(response: 404, description: "User not found")]
    public function toggleActive(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'is_active' => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user->is_active = $request->input('is_active');
        $user->save();

        Log::info($user->is_active ? 'admin.user.activate' : 'admin.user.deactivate', [
            'admin_id'  => auth()->id(),
            'target_id' => $user->id,
        ]);

        return response()->json([
            'message' => $user->is_active ? 'User has been activated' : 'User has been deactivated',
            'user' => $user
        ]);
    }

    #[OA\Post(
        path: "/api/admin/users/bulk-block",
        summary: "Admin: Bulk block users",
        tags: ["Admin Users"]
    )]
    #[OA\Security(['bearerAuth' => []])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: "user_ids",
                    type: "array",
                    items: new OA\Items(type: "integer")
                ),
                new OA\Property(property: "reason", type: "string", nullable: true)
            ]
        )
    )]
    #[OA\Response(response: 200, description: "Users blocked")]
    public function bulkBlock(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_ids' => ['required', 'array'],
            'user_ids.*' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $userIds = $request->input('user_ids');
        $reason = $request->input('reason');
        $now = now();
        $authId = auth()->id();

        $affectedRows = User::whereIn('id', $userIds)
            ->update([
                'is_blocked' => true,
                'block_reason' => $reason,
                'blocked_at' => $now,
                'blocked_by' => $authId
            ]);

        Log::info('admin.user.bulk_block', [
            'admin_id'      => $authId,
            'target_ids'    => $userIds,
            'affected_rows' => $affectedRows,
            'reason'        => $reason,
        ]);

        return response()->json([
            'message' => "{$affectedRows} users have been blocked",
            'blocked_count' => $affectedRows
        ]);
    }
}
