<?php

namespace Tests\Feature;

use App\Http\Resources\UserResource;
use App\Models\GradeRange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class UserResourceContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_resource_preserves_absent_defaults_dates_and_loaded_relations(): void
    {
        $user = User::create([
            'name' => 'Student', 'email' => 'student@example.test', 'password' => 'secret',
            'birthday' => '2010-03-12', 'role' => 'student',
        ]);
        $this->assertSame($user->toArray(), (new UserResource($user))->resolve());
        $this->assertArrayNotHasKey('photo', (new UserResource($user))->resolve());
        $this->assertArrayNotHasKey('grade_range', (new UserResource($user))->resolve());

        $user->refresh()->load('gradeRange');
        $this->assertSame($user->toArray(), (new UserResource($user))->resolve());
        $this->assertNull((new UserResource($user))->resolve()['grade_range']);

        $user->update(['grade_range_id' => GradeRange::factory()->create()->id]);
        $user->load('gradeRange');
        $this->assertSame($user->toArray(), (new UserResource($user))->resolve());
        $this->assertArrayNotHasKey('password', (new UserResource($user))->resolve());
    }

    public function test_admin_users_endpoint_keeps_native_pagination_including_empty_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $users = User::factory()->count(3)->create()->map->fresh();

        foreach ([1, 2, 3] as $page) {
            $paginator = new LengthAwarePaginator($users->forPage($page, 2)->values(), 3, 2, $page, [
                'path' => url('/api/admin/users'),
            ]);
            $expected = json_decode($paginator->toJson(), true, flags: JSON_THROW_ON_ERROR);

            $this->actingAs($admin)
                ->getJson('/api/admin/users?role=student&perPage=2&page='.$page)
                ->assertOk()
                ->assertExactJson($expected);
        }
    }

    public function test_profile_endpoint_preserves_raw_user_envelope_and_grade_range(): void
    {
        $user = User::factory()->create(['grade_range_id' => GradeRange::factory()->create()->id]);
        $expected = $user->load('gradeRange')->toArray();
        $this->actingAs($user)->getJson('/api/user')->assertOk()->assertExactJson($expected);
    }

    public function test_login_keeps_user_fields_and_does_not_expose_credentials(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $response = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertJsonStructure(['token', 'user']);
        $this->assertSame($user->fresh()->load('gradeRange')->toArray(), $response->json('user'));
        $this->assertArrayNotHasKey('password', $response->json('user'));
        $this->assertArrayNotHasKey('remember_token', $response->json('user'));
        $this->assertArrayNotHasKey('data', $response->json());
    }
}
