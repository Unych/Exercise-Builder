<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\UserCollection;
use App\Http\Resources\UserResource;
use App\Repositories\UserRepository;
use App\Services\Admin\UserManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserManagementService $userManagementService,
    ) {}

    /**
     * Admin: Get list of users
     *
     * Returns a paginated list of users with optional filters. Admin only.
     *
     * @group Admin Users
     *
     * @authenticated
     *
     * @queryParam page integer Minimum: 1. Example: 1
     * @queryParam perPage integer No application maximum is enforced. Example: 10
     * @queryParam search string Search by name or email Example: example
     * @queryParam status string active | inactive | blocked | all Example: example
     * @queryParam role string admin | student | all Example: example
     *
     * @responseFile 200 docs/responses/UserManagementController_index-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     *
     * @responseFile 403 docs/responses/UserManagementController_index-403.json
     *
     * @responseField data.blocked_by ?integer Blocking administrator ID.
     * @responseField data.grade_range_id ?integer Grade range ID.
     * @responseField from ?integer First item number, or null on an empty page.
     * @responseField to ?integer Last item number, or null on an empty page.
     */
    public function index(Request $request)
    {
        $perPage = $request->input('perPage', 10);
        $search = $request->input('search', '');
        $status = $request->input('status', 'all');
        $role = $request->input('role', 'all');

        $users = $this->userRepository->paginate($perPage, $search, $status, $role);

        foreach ($users as $user) {
            $user->photo = $user->photo ? asset('storage/photos/'.$user->photo) : null;
        }

        return response()->json(new UserCollection($users));
    }

    /**
     * Admin: Get user by ID
     *
     * @group Admin Users
     *
     * @authenticated
     *
     * @urlParam id integer required  Example: 1
     *
     * @responseFile 200 docs/responses/UserManagementController_show-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 404 scenario="User not found"
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     *
     * @responseField blocked_by ?integer Blocking administrator ID.
     * @responseField grade_range_id ?integer Grade range ID.
     */
    public function show($id)
    {
        $user = $this->userRepository->findOrFail($id);
        $user->photo = $user->photo ? asset('storage/photos/'.$user->photo) : null;

        return response()->json(new UserResource($user));
    }

    /**
     * Admin: Update user
     *
     * @group Admin Users
     *
     * @authenticated
     *
     * @urlParam id integer required  Example: 1
     *
     * @bodyParam name string required  Example: example
     * @bodyParam email string required  Example: example
     * @bodyParam role string required Allowed: admin, student. Example: admin
     * @bodyParam is_active boolean  Example: true
     * @bodyParam is_blocked boolean  Example: true
     * @bodyParam block_reason string May be null. Example: example
     * @bodyParam password string May be null. Example: example
     * @bodyParam birthday string May be null. Example: example
     * @bodyParam grade_range_id integer May be null. Example: 1
     *
     * @responseFile 200 docs/responses/UserManagementController_update-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Validation error; update returns errors only, block/activate/bulk-block return message and errors."
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="User not found; update validates before lookup, block/activate look up before validation."
     *
     * @responseField user.blocked_by ?integer Blocking administrator ID.
     * @responseField user.grade_range_id ?integer Grade range ID.
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$id,
            'role' => ['required', Rule::in(UserRole::cases())],
            'is_active' => 'nullable|boolean',
            'is_blocked' => 'nullable|boolean',
            'block_reason' => 'nullable|string|max:500',
            'password' => 'nullable|string|min:8',
            'birthday' => 'nullable|date',
            'grade_range_id' => 'nullable|exists:grade_ranges,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $this->userRepository->findOrFail($id);

        $this->userManagementService->update($user, $request->all());

        return response()->json(['message' => 'User updated successfully', 'user' => new UserResource($user)]);
    }

    /**
     * Admin: Delete user
     *
     * @group Admin Users
     *
     * @authenticated
     *
     * @urlParam id integer required  Example: 1
     *
     * @responseFile 200 docs/responses/UserManagementController_destroy-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="Not found"
     */
    public function destroy($id)
    {
        $user = $this->userRepository->findOrFail($id);

        if (! $this->userManagementService->delete($user)) {
            return response()->json(['message' => 'Cannot delete admin user'], 403);
        }

        return response()->json([
            'message' => 'User successfully deleted',
        ]);
    }

    /**
     * Admin: Block or unblock user
     *
     * @group Admin Users
     *
     * @authenticated
     *
     * @urlParam id integer required  Example: 1
     *
     * @bodyParam is_blocked boolean required  Example: true
     * @bodyParam reason string May be null. Example: example
     *
     * @responseFile 200 docs/responses/UserManagementController_toggleBlock-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Validation error; update returns errors only, block/activate/bulk-block return message and errors."
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 404 scenario="User not found; update validates before lookup, block/activate look up before validation."
     *
     * @responseField user.blocked_by ?integer Blocking administrator ID.
     * @responseField user.grade_range_id ?integer Grade range ID.
     */
    public function setBlocked(Request $request, $id)
    {
        $user = $this->userRepository->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'is_blocked' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $isBlocked = $request->input('is_blocked');
        $this->userManagementService->setBlocked($user, $request->all());

        return response()->json([
            'message' => $isBlocked ? 'User has been blocked' : 'User has been unblocked',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Admin: Activate or deactivate user
     *
     * Allows an administrator to activate or deactivate a user account.
     *
     * @group Admin Users
     *
     * @authenticated
     *
     * @urlParam id integer required User ID Example: 1
     *
     * @bodyParam is_active boolean required Set true to activate, false to deactivate Example: true
     *
     * @responseFile 200 docs/responses/UserManagementController_toggleActive-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 422 scenario="Validation error; update returns errors only, block/activate/bulk-block return message and errors."
     * @response 404 scenario="User not found; update validates before lookup, block/activate look up before validation."
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     *
     * @responseField user.blocked_by ?integer Blocking administrator ID.
     * @responseField user.grade_range_id ?integer Grade range ID.
     */
    public function setActive(Request $request, $id)
    {
        $user = $this->userRepository->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'is_active' => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $this->userManagementService->setActive($user, $request->all());

        return response()->json([
            'message' => $user->is_active ? 'User has been activated' : 'User has been deactivated',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Admin: Bulk block users
     *
     * @group Admin Users
     *
     * @authenticated
     *
     * @bodyParam user_ids integer[] required  Example: [1]
     * @bodyParam reason string May be null. Example: example
     *
     * @responseFile 200 docs/responses/UserManagementController_bulkBlock-200.json
     *
     * @response 401 {"message":"Unauthenticated."}
     * @response 403 scenario="Role denied or account blocked/inactive; status field depends on middleware."
     * @response 422 scenario="Validation error; update returns errors only, block/activate/bulk-block return message and errors."
     */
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
                'errors' => $validator->errors(),
            ], 422);
        }

        $affectedRows = $this->userManagementService->blockMany($request->all());

        return response()->json([
            'message' => "{$affectedRows} users have been blocked",
            'blocked_count' => $affectedRows,
        ]);
    }
}
