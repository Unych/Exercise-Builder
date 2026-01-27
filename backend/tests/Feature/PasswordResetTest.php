<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;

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
                 ->assertJson(['message' => 'Ссылка для сброса пароля отправлена на ваш email']);
    }

    public function test_user_can_reset_password()
    {
        $user = User::factory()->create(['password' => bcrypt('oldpassword')]);

        // Сначала запросим сброс пароля
        $response = $this->postJson('/api/password/email', [
            'email' => $user->email,
        ]);

        // Предположим, что мы получили токен для сброса пароля
        $token = Password::createToken($user);

        // Теперь сбросим пароль
        $response = $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
            'token' => $token,
        ]);

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Пароль успешно сброшен']);

        // Проверим, что новый пароль установлен
        $this->assertTrue(\Hash::check('newpassword', $user->fresh()->password));
    }
}