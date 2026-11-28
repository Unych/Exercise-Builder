<?php

namespace Tests\Feature;

use App\Models\GradeRange;
use App\Models\Recommendation;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueryContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_filters_sort_order_and_second_page(): void
    {
        $a = Trainer::factory()->create(['name' => 'Alpha', 'category' => 'custom', 'type' => 'numeric']);
        $b = Trainer::factory()->create(['name' => 'Beta', 'category' => 'custom', 'type' => 'numeric']);
        Trainer::factory()->create(['name' => 'Hidden', 'category' => 'custom', 'is_active' => false]);
        Trainer::factory()->create(['category' => 'other']);
        Trainer::factory()->create(['category' => 'custom', 'type' => 'quiz']);
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/trainers?category=custom&type=numeric&limit=1')->assertJsonPath('data.0.id', $a->id)->assertJsonPath('pagination.total', 2);
        $this->getJson('/api/trainers?category=custom&type=numeric&limit=1&page=2')->assertJsonPath('data.0.id', $b->id);
        $grade = GradeRange::factory()->create();
        $first = TrainerChain::factory()->create(['grade_range_id' => $grade->id]);
        $last = TrainerChain::factory()->create(['grade_range_id' => $grade->id]);
        TrainerChain::factory()->create();
        TrainerChain::factory()->create(['grade_range_id' => $grade->id, 'is_active' => false]);
        $this->getJson('/api/trainer-chains?grade='.$grade->id.'&limit=1')->assertJsonPath('data.0.id', $last->id)->assertJsonPath('pagination.total', 2)->assertJsonPath('data.0.grade_range', $grade->label);
        $this->getJson('/api/trainer-chains?grade='.$grade->id.'&limit=1&page=2')->assertJsonPath('data.0.id', $first->id);
        $this->actingAs(User::factory()->admin()->create());
        $this->getJson('/api/admin/trainers?category=custom&type=numeric&active=1&limit=1')->assertJsonPath('data.0.id', $b->id)->assertJsonPath('pagination.total', 2);
    }

    public function test_other_users_cannot_read_or_finish_the_session(): void
    {
        $owner = User::factory()->create();
        $trainer = Trainer::factory()->create();
        $chain = TrainerChain::factory()->create(['trainers' => [$trainer->id]]);
        $session = TrainerChainSession::factory()->create(['user_id' => $owner->id, 'trainer_chain_id' => $chain->id]);
        $item = TrainerChainSessionItem::factory()->create(['chain_session_id' => $session->id, 'trainer_id' => $trainer->id]);
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/trainer-chains/'.$chain->id.'/active-session')->assertExactJson(['session' => null, 'current_item' => null]);
        $base = '/api/trainer-chains/'.$chain->id.'/sessions/'.$session->session_token;
        $this->postJson($base.'/finish-item/'.$trainer->id, ['correct_answers' => 1, 'total_answers' => 1])->assertStatus(422)->assertJsonPath('message', 'Active chain session not found');
        $this->postJson($base.'/finish')->assertStatus(422);
        $this->assertFalse($item->fresh()->is_completed);
        $this->assertTrue($session->fresh()->status);
        $session->update(['status' => false, 'finished_at' => now()]);
        $this->getJson('/api/trainer-chains/'.$chain->id.'/results')->assertNotFound();
        $this->actingAs($owner)->getJson('/api/trainer-chains/'.$chain->id.'/results')->assertOk();
    }

    public function test_numeric_string_ids_keep_existing_strict_membership_behavior(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $trainer = Trainer::factory()->create();
        $rec = Recommendation::factory()->create();
        $payload = ['name' => 'String IDs', 'trainers' => [(string) $trainer->id], 'grade_range_id' => GradeRange::factory()->create()->id, 'recommendation_ids' => ['1' => [(string) $rec->id], '2' => [(string) $rec->id], '3' => [(string) $rec->id]], 'is_active' => true];
        $id = $this->postJson('/api/admin/trainer-chains', $payload)->assertCreated()->assertJsonPath('trainers.0', (string) $trainer->id)->json('id');
        $token = $this->postJson('/api/trainer-chains/'.$id.'/start-session')->assertOk()->json('session.session_token');
        $this->postJson('/api/trainer-chains/'.$id.'/sessions/'.$token.'/start-item/'.$trainer->id)->assertStatus(422)->assertJsonPath('message', 'Trainer does not belong to this chain');
    }

    public function test_missing_models_keep_lookup_and_validation_priority(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        foreach (['trainers', 'trainer-chains', 'recommendations'] as $resource) {
            $this->putJson('/api/admin/'.$resource.'/999999', [])->assertNotFound();
            $this->deleteJson('/api/admin/'.$resource.'/999999')->assertNotFound();
        }
        $this->getJson('/api/admin/trainers/999999')->assertNotFound();
        foreach (['admin/trainer-chains', 'admin/recommendations', 'trainer-chains', 'recommendation'] as $resource) {
            $this->getJson('/api/'.$resource.'/999999')->assertStatus(500)->assertExactJson(['message' => 'Internal server error']);
        }
    }
}
