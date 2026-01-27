<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Настройка URL для сброса пароля
        ResetPassword::createUrlUsing(function ($user, string $token) {
            return env('', 'http://localhost:').'/reset-password?token='.$token.'&email='.urlencode($user->email);
        });
    }
}
