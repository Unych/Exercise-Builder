<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\AuthException;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AuthService
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function register(array $data): array
    {
        $user = $this->userRepository->create([
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'password' => Hash::make($data['password'] ?? null),
            'birthday' => $data['birthday'] ?? null,
            'grade_range_id' => $data['grade_range_id'] ?? null,
            'role' => UserRole::Student->value,
            'is_active' => true,
            'is_blocked' => false,
        ]);

        $token = $user->createToken('API Token')->plainTextToken;

        return [
            'user' => $user->load('gradeRange'),
            'token' => $token,
        ];
    }

    public function login(array $credentials): array
    {
        if (! Auth::attempt($credentials)) {
            throw new AuthException('Invalid credentials');
        }

        $user = Auth::user();

        if ($user->is_blocked) {
            throw new AuthException(
                'User is blocked'.($user->block_reason ? ': '.$user->block_reason : '')
            );
        }

        if (! $user->is_active) {
            throw new AuthException('User is inactive');
        }

        $this->userRepository->update($user, [
            'last_login_at' => now(),
        ]);

        return [
            'user' => $user->load('gradeRange'),
            'token' => $user->createToken('API Token')->plainTextToken,
        ];
    }

    public function logout(?User $user): void
    {
        $token = $user?->currentAccessToken();

        if ($token) {
            $token->delete();
        }
    }

    public function updateProfile(User $user, array $data, bool $hasCurrentPassword): bool
    {
        if ($hasCurrentPassword) {
            if (! Hash::check($data['current_password'] ?? null, $user->password)) {
                return false;
            }
        }

        $this->userRepository->update($user, [
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'birthday' => $data['birthday'] ?? null,
            'grade_range_id' => $data['grade_range_id'] ?? null,
            'password' => ! blank($data['new_password'] ?? null)
                ? Hash::make($data['new_password'] ?? null)
                : $user->password,
        ]);

        return true;
    }

    public function updatePhoto(User $user, UploadedFile $file): string
    {
        if ($user->photo) {
            Storage::disk('public')->delete('photos/'.$user->photo);
        }

        $filename = uniqid('', true).'.'.$file->getClientOriginalExtension();
        $file->storeAs('photos', $filename, 'public');

        $this->userRepository->update($user, [
            'photo' => $filename,
        ]);

        return $filename;
    }
}
