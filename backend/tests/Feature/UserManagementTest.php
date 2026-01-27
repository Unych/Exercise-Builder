<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_users()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $response = $this->actingAs($admin)
                         ->getJson('/api/admin/users');

        $response->assertStatus(200)
                 ->assertJsonStructure(['data']);
    }

    public function test_admin_can_block_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['is_blocked' => false]);

        $response = $this->actingAs($admin)
                         ->postJson("/api/admin/users/{$user->id}/block", [
                             'is_blocked' => true,
                             'reason' => 'Violation of rules',
                         ]);

        $response->assertStatus(200)
                 ->assertJson(['message' => 'User has been blocked']);
    }

    public function test_admin_can_delete_user()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        $response = $this->actingAs($admin)
                         ->deleteJson("/api/admin/users/{$user->id}");

        $response->assertStatus(200)
                 ->assertJson(['message' => 'User successfully deleted']);
    }
}