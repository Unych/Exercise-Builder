<?php

namespace App\Services\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserManagementService
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function update(User $user, array $data): void
    {
        $previousRole = $user->role;
        $user->name = $data['name'] ?? null;
        $user->email = $data['email'] ?? null;
        $user->role = $data['role'] ?? null;
        $user->birthday = $data['birthday'] ?? null;
        $user->grade_range_id = $data['grade_range_id'] ?? null;

        if ($previousRole !== $user->role) {
            Log::info('admin.user.role_change', [
                'admin_id' => auth()->id(),
                'target_id' => $user->id,
                'from' => $previousRole,
                'to' => $user->role,
            ]);
        }

        if (array_key_exists('is_active', $data)) {
            $user->is_active = (bool) ($data['is_active'] ?? null);
        }

        if (array_key_exists('is_blocked', $data)) {
            $becameBlocked = (bool) ($data['is_blocked'] ?? null);
            $user->is_blocked = $becameBlocked;

            if ($becameBlocked) {
                $user->block_reason = $data['block_reason'] ?? null;
                $user->blocked_at = $user->blocked_at ?? now();
                $user->blocked_by = $user->blocked_by ?? auth()->id();
            } else {
                $user->block_reason = null;
                $user->blocked_at = null;
                $user->blocked_by = null;
            }
        }

        if (! blank($data['password'] ?? null)) {
            $user->password = Hash::make($data['password'] ?? null);
        }

        $this->userRepository->save($user);
    }

    public function delete(User $user): bool
    {
        if ($user->role === UserRole::Admin->value) {
            return false;
        }

        Log::info('admin.user.delete', [
            'admin_id' => auth()->id(),
            'target_id' => $user->id,
            'target_role' => $user->role,
        ]);

        $this->userRepository->delete($user);

        return true;
    }

    public function setBlocked(User $user, array $data): void
    {
        $isBlocked = $data['is_blocked'] ?? null;

        $user->is_blocked = $isBlocked;

        if ($isBlocked) {
            $user->block_reason = $data['reason'] ?? null;
            $user->blocked_at = now();
            $user->blocked_by = auth()->id();
        } else {
            $user->block_reason = null;
            $user->blocked_at = null;
            $user->blocked_by = null;
        }

        $this->userRepository->save($user);

        Log::info($isBlocked ? 'admin.user.block' : 'admin.user.unblock', [
            'admin_id' => auth()->id(),
            'target_id' => $user->id,
            'reason' => $isBlocked ? ($data['reason'] ?? null) : null,
        ]);
    }

    public function setActive(User $user, array $data): void
    {
        $user->is_active = $data['is_active'] ?? null;
        $this->userRepository->save($user);

        Log::info($user->is_active ? 'admin.user.activate' : 'admin.user.deactivate', [
            'admin_id' => auth()->id(),
            'target_id' => $user->id,
        ]);
    }

    public function blockMany(array $data): int
    {
        $userIds = $data['user_ids'] ?? null;
        $reason = $data['reason'] ?? null;
        $now = now();
        $authId = auth()->id();

        $affectedRows = $this->userRepository->blockMany($userIds, [
            'is_blocked' => true,
            'block_reason' => $reason,
            'blocked_at' => $now,
            'blocked_by' => $authId,
        ]);

        Log::info('admin.user.bulk_block', [
            'admin_id' => $authId,
            'target_ids' => $userIds,
            'affected_rows' => $affectedRows,
            'reason' => $reason,
        ]);

        return $affectedRows;
    }
}
