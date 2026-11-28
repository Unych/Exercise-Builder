<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_password_reset_link()
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/password/email', [
            'email' => $user->email,
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Если такой email зарегистрирован, мы отправили на него ссылку для сброса пароля.']);
    }

    public function test_user_can_reset_password()
    {
        $user = User::factory()->create([
            'password' => bcrypt('oldpassword'),
            'remember_token' => 'old-remember-token',
        ]);
        $user->createToken('browser');
        $user->createToken('mobile');
        $resetEvents = [];
        Event::listen(PasswordReset::class, function (PasswordReset $event) use (&$resetEvents) {
            $savedUser = $event->user->fresh();
            $resetEvents[] = [
                'user_id' => $savedUser->id,
                'password' => $savedUser->password,
                'remember_token' => $savedUser->remember_token,
                'tokens_count' => $savedUser->tokens()->count(),
            ];
        });

        $this->postJson('/api/password/email', [
            'email' => $user->email,
        ]);

        $token = Password::createToken($user);

        $response = $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
            'token' => $token,
        ]);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Пароль успешно сброшен']);

        $savedUser = $user->fresh();
        $this->assertTrue(Hash::check('newpassword', $savedUser->password));
        $this->assertNotSame('old-remember-token', $savedUser->remember_token);
        $this->assertSame(60, strlen($savedUser->remember_token));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame([
            [
                'user_id' => $user->id,
                'password' => $savedUser->password,
                'remember_token' => $savedUser->remember_token,
                'tokens_count' => 0,
            ],
        ], $resetEvents);
    }

    public function test_invalid_reset_token_preserves_password_and_access_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('browser');
        $user->createToken('mobile');
        $originalUser = $user->fresh()->getRawOriginal();
        $originalTokens = $user->tokens()->orderBy('id')->get()->toArray();
        Password::createToken($user);
        Event::fake([PasswordReset::class]);

        $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
            'token' => 'invalid-token',
        ])->assertStatus(422)->assertExactJson([
            'errors' => ['email' => ['Не удалось сбросить пароль']],
        ]);

        $this->assertSame($originalUser, $user->fresh()->getRawOriginal());
        $this->assertSame($originalTokens, $user->tokens()->orderBy('id')->get()->toArray());
        Event::assertNotDispatched(PasswordReset::class);
    }
}
