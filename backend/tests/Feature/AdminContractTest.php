<?php

namespace Tests\Feature;

use App\Models\GradeRange;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Models\TrainerChainSessionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_trainer_crud_preserves_validation_json_and_resource_wrappers(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson('/api/admin/trainers', [])->assertStatus(422)->assertJsonValidationErrors(['name', 'type', 'category', 'mechanic_config']);
        $payload = ['name' => 'Contract trainer', 'type' => 'numeric', 'category' => 'any custom category', 'mechanic_config' => ['correct_answer' => 3, 'extra' => true], 'is_active' => true];
        $id = $this->postJson('/api/admin/trainers', $payload)->assertStatus(201)->assertJsonPath('data.category', 'any custom category')->json('data.id');
        $this->getJson("/api/admin/trainers/{$id}")->assertOk()->assertJsonPath('id', $id);
        $this->getJson('/api/admin/trainers?type=numeric&limit=1')->assertOk()->assertJsonPath('pagination.per_page', 1)->assertJsonCount(1, 'data');
        $this->putJson("/api/admin/trainers/{$id}", ['mechanic_config' => ['correct_answer' => 9]])->assertOk()->assertJsonPath('data.mechanic_config', ['correct_answer' => 9]);
        $this->assertSame(['correct_answer' => 9], Trainer::findOrFail($id)->mechanic_config);
        $this->putJson("/api/admin/trainers/{$id}", ['type' => 'invalid'])->assertStatus(422)->assertJsonPath('errors.type.0', 'The specified trainer type does not exist.');
        $this->postJson("/api/admin/trainers/{$id}/toggle")->assertOk()->assertJsonPath('is_active', false);
        $this->getJson("/api/admin/trainers/{$id}/stats")->assertOk()->assertExactJson(['user_stats' => []]);
        $this->deleteJson("/api/admin/trainers/{$id}")->assertOk()->assertExactJson(['message' => 'Deleted']);
        $this->assertDatabaseMissing('trainers', ['id' => $id]);
    }

    public function test_referenced_trainer_cannot_be_deleted_and_image_is_preserved(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/used.png', 'fixture');
        $trainer = Trainer::factory()->create(['image' => 'media/used.png']);
        TrainerChainSessionItem::factory()->create(['trainer_id' => $trainer->id]);
        $this->actingAs(User::factory()->admin()->create())->deleteJson("/api/admin/trainers/{$trainer->id}")->assertStatus(422)->assertExactJson(['message' => 'Невозможно удалить — есть связанные сессии']);
        $this->assertDatabaseHas('trainers', ['id' => $trainer->id]);
        Storage::disk('public')->assertExists('media/used.png');
    }

    public function test_recommendation_and_chain_crud(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $recommendation = $this->postJson('/api/admin/recommendations', ['text' => 'Advice', 'image' => null])->assertStatus(201)->json('data.id');
        $this->getJson('/api/admin/recommendations')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/admin/recommendations/{$recommendation}")->assertOk()->assertJsonPath('text', 'Advice');
        $this->getJson("/api/recommendation/{$recommendation}")->assertOk()->assertJsonPath('data.text', 'Advice');
        $this->putJson("/api/admin/recommendations/{$recommendation}", ['text' => 'Updated'])->assertOk()->assertJsonPath('data.text', 'Updated');
        $ids = Trainer::factory()->count(2)->create()->modelKeys();
        $payload = ['name' => 'Contract chain', 'trainers' => array_reverse($ids), 'grade_range_id' => GradeRange::factory()->create()->id, 'recommendation_ids' => ['1' => [$recommendation], '2' => [$recommendation], '3' => [$recommendation]], 'is_active' => true];
        $chain = $this->postJson('/api/admin/trainer-chains', $payload)->assertStatus(201)->json('id');
        $this->assertNotNull($chain);
        $this->getJson('/api/admin/trainer-chains')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/admin/trainer-chains/{$chain}")->assertOk()->assertJsonPath('trainers', array_reverse($ids));
        $this->putJson("/api/admin/trainer-chains/{$chain}", ['name' => 'Only name'])->assertStatus(422)->assertJsonValidationErrors(['trainers', 'grade_range_id', 'recommendation_ids']);
        $payload['name'] = 'Renamed';
        $newGrade = GradeRange::factory()->create();
        $payload['grade_range_id'] = $newGrade->id;
        $this->putJson("/api/admin/trainer-chains/{$chain}", $payload)->assertOk()->assertJsonPath('name', 'Renamed')->assertJsonPath('grade_range', $newGrade->label);
        $this->getJson("/api/admin/trainer-chains/{$chain}")->assertOk()->assertJsonPath('grade_range', $newGrade->label);
        $this->getJson("/api/trainer-chains/{$chain}")->assertOk()->assertJsonPath('grade_range', $newGrade->label);
        $this->assertSame(array_reverse($ids), TrainerChain::findOrFail($chain)->trainers);
        $this->assertSame($payload['recommendation_ids'], TrainerChain::findOrFail($chain)->recommendation_ids);
        $this->deleteJson("/api/admin/trainer-chains/{$chain}")->assertOk()->assertJsonPath('message', 'Trainer chain deleted successfully');
        $this->deleteJson("/api/admin/recommendations/{$recommendation}")->assertOk()->assertExactJson(['message' => 'Deleted']);
    }

    public function test_user_management_validation_order_and_status_metadata(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $this->actingAs($admin);
        // Existing order differs: update validates first; block looks up the user first.
        $this->putJson('/api/admin/users/999999', [])->assertStatus(422)->assertJsonStructure(['errors'])->assertJsonMissingPath('message');
        $this->postJson('/api/admin/users/999999/block', [])->assertNotFound();
        $this->postJson("/api/admin/users/{$user->id}/block", [])->assertStatus(422)->assertJsonPath('message', 'Validation failed');
        $this->getJson('/api/admin/users?search='.$user->email)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/admin/users/{$user->id}")->assertOk()->assertJsonPath('id', $user->id);
        $this->putJson("/api/admin/users/{$user->id}", ['name' => 'Edited', 'email' => $user->email, 'role' => 'student'])->assertOk()->assertJsonPath('user.name', 'Edited');
        $this->postJson("/api/admin/users/{$user->id}/block", ['is_blocked' => true, 'reason' => 'Reason'])->assertOk()->assertJsonPath('user.blocked_by', $admin->id)->assertJsonPath('user.block_reason', 'Reason');
        $this->postJson("/api/admin/users/{$user->id}/block", ['is_blocked' => false])->assertOk()->assertJsonPath('user.blocked_by', null)->assertJsonPath('user.block_reason', null);
        $this->postJson("/api/admin/users/{$user->id}/activate", ['is_active' => false])->assertOk()->assertJsonPath('user.is_active', false);
        $this->postJson('/api/admin/users/bulk-block', ['user_ids' => [$user->id], 'reason' => 'Bulk'])->assertOk()->assertJsonPath('blocked_count', 1);
        $this->assertTrue($user->fresh()->is_blocked);
        $this->deleteJson("/api/admin/users/{$admin->id}")->assertForbidden()->assertJsonPath('message', 'Cannot delete admin user');
        $this->deleteJson("/api/admin/users/{$user->id}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_media_upload_delete_and_validation(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
        $path = $this->postJson('/api/admin/media/upload', ['file' => UploadedFile::fake()->image('sample.png')])->assertStatus(201)->assertJsonStructure(['url', 'path'])->json('path');
        Storage::disk('public')->assertExists($path);
        $this->postJson('/api/admin/media/upload', ['file' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')])->assertStatus(422);
        $this->deleteJson('/api/admin/media/delete', ['path' => 'outside.txt'])->assertStatus(422);
        $this->deleteJson('/api/admin/media/delete', ['path' => $path])->assertOk()->assertExactJson(['message' => 'File removed successfully']);
        Storage::disk('public')->assertMissing($path);
        $this->deleteJson('/api/admin/media/delete', ['path' => $path])->assertOk();
    }
}
