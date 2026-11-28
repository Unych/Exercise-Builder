<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function sendResetLink(array $credentials): string
    {
        return Password::sendResetLink($credentials);
    }

    public function reset(array $credentials): string
    {
        return Password::reset(
            $credentials,
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ]);
                $this->userRepository->save($user);
                $this->userRepository->revokeAllAccessTokens($user);

                event(new PasswordReset($user));
            }
        );
    }
}
