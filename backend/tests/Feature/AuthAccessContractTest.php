<?php

namespace Tests\Feature;

use App\Models\GradeRange;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAccessContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_access_and_account_flags(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $user = User::factory()->create();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertForbidden()->assertExactJson(['message' => 'Invalid credentials']);
        $user->update(['is_blocked' => true, 'block_reason' => 'Reason']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden()->assertExactJson(['message' => 'User is blocked: Reason']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $user->update(['is_blocked' => false, 'is_active' => false]);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden()->assertExactJson(['message' => 'User is inactive']);
        $this->actingAs($user)->getJson('/api/user')->assertForbidden()->assertJsonPath('status', 'inactive');
        $user->update(['is_active' => true]);
        $this->actingAs($user)->getJson('/api/admin/users')->assertForbidden()->assertExactJson(['message' => 'Forbidden']);
    }

    public function test_profile_and_photo_preserve_errors_and_storage(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/user')->assertOk()->assertJsonPath('role', 'student');
        $this->putJson('/api/user/profile', [])->assertStatus(422)->assertJsonValidationErrors(['name', 'email']);
        $data = ['name' => 'Updated', 'email' => $user->email, 'grade_range_id' => GradeRange::factory()->create()->id, 'current_password' => 'wrong', 'new_password' => 'newpassword', 'new_password_confirmation' => 'newpassword'];
        $this->putJson('/api/user/profile', $data)->assertStatus(422)->assertExactJson(['message' => 'Current password is incorrect']);
        $data['current_password'] = 'password';
        $this->putJson('/api/user/profile', $data)->assertOk()->assertJsonPath('user.name', 'Updated');
        $this->assertTrue(Hash::check('newpassword', $user->fresh()->password));
        $this->postJson('/api/user/photo', ['photo' => UploadedFile::fake()->image('photo.png')])->assertOk()->assertJsonStructure(['message', 'photo_path']);
        $first = $user->fresh()->photo;
        Storage::disk('public')->assertExists('photos/'.$first);
        $this->postJson('/api/user/photo', ['photo' => UploadedFile::fake()->image('next.png')])->assertOk();
        Storage::disk('public')->assertMissing('photos/'.$first);
    }

    public function test_logout_removes_only_current_token_and_reset_removes_all(): void
    {
        $user = User::factory()->create();
        $first = $user->createToken('first');
        $second = $user->createToken('second');
        $this->withToken($first->plainTextToken)->postJson('/api/logout')->assertOk()->assertExactJson(['message' => 'Logged out']);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $first->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $second->accessToken->id]);
        $token = Password::createToken($user);
        $this->postJson('/api/password/reset', ['email' => $user->email, 'token' => $token, 'password' => 'changedpassword', 'password_confirmation' => 'changedpassword'])->assertOk();
        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(Hash::check('changedpassword', $user->fresh()->password));
        $this->postJson('/api/password/reset', ['email' => $user->email, 'token' => 'invalid', 'password' => 'changedpassword', 'password_confirmation' => 'changedpassword'])->assertStatus(422)->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_inactive_trainer_responses_remain_distinct(): void
    {
        $trainer = Trainer::factory()->create(['is_active' => false]);
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/trainers')->assertOk()->assertJsonCount(0, 'data');
        // Existing controller catches abort(404) and returns 500 on show; separate bugfix.
        $this->getJson("/api/trainers/{$trainer->id}")->assertStatus(500)->assertExactJson(['message' => 'Internal server error']);
        $this->getJson("/api/trainers/{$trainer->id}/intro")->assertNotFound()->assertJsonPath('message', 'Тренажёр недоступен');
        $this->postJson("/api/trainers/{$trainer->id}/submit", ['answer' => 3])->assertNotFound();
        $trainer->update(['is_active' => true]);
        $this->getJson("/api/trainers/{$trainer->id}")->assertOk()->assertJsonPath('data.type', 'numeric');
        $this->getJson("/api/trainers/{$trainer->id}/intro")->assertOk();
    }

    public function test_array_current_password_keeps_existing_error_and_does_not_update_profile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->putJson('/api/user/profile', [
            'name' => 'Must not be saved', 'email' => $user->email, 'current_password' => [],
        ])->assertStatus(500)->assertExactJson(['message' => 'Internal server error']);
        $this->assertNotSame('Must not be saved', $user->fresh()->name);
    }
}
