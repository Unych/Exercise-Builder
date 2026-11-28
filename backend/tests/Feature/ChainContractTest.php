<?php

namespace Tests\Feature;

use App\Models\Recommendation;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ChainContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_chain_with_retries_access_checks_and_results(): void
    {
        $this->travelTo(Carbon::parse('2025-12-20 12:00:00'));
        $user = User::factory()->create();
        $trainers = Trainer::factory()->count(2)->create();
        $chain = TrainerChain::factory()->create(['trainers' => $trainers->modelKeys()]);
        $this->actingAs($user);
        $this->getJson("/api/trainer-chains/{$chain->id}/active-session")->assertExactJson(['session' => null, 'current_item' => null]);
        $this->getJson("/api/trainer-chains/{$chain->id}/results")->assertStatus(404)->assertExactJson(['message' => 'Chain results not found']);
        $start = $this->postJson("/api/trainer-chains/{$chain->id}/start-session")->assertOk()->assertJsonPath('session.status', true)->json('session');
        $base = "/api/trainer-chains/{$chain->id}/sessions/{$start['session_token']}";
        $this->postJson("/api/trainer-chains/{$chain->id}/start-session")->assertJsonPath('session.id', $start['id']);
        $this->assertDatabaseCount('trainer_chain_sessions', 1);
        $this->postJson($base.'/finish')->assertStatus(422)->assertJsonPath('message', 'Cannot finish empty chain session');
        $this->postJson($base.'/start-item/'.$trainers[1]->id)->assertStatus(422)->assertJsonPath('message', 'Trainer order violation in chain');
        $this->actingAs(User::factory()->create())->postJson($base.'/start-item/'.$trainers[0]->id)->assertStatus(422)->assertJsonPath('message', 'Active chain session not found');
        $this->actingAs($user);
        foreach ($trainers as $trainer) {
            $item = $this->postJson($base.'/start-item/'.$trainer->id)->assertOk()->json('item.id');
            $this->postJson($base.'/start-item/'.$trainer->id)->assertJsonPath('item.id', $item);
            $this->getJson("/api/trainer-chains/{$chain->id}/active-session")->assertJsonPath('current_item.id', $item);
            $this->postJson($base.'/finish-item/'.$trainer->id, ['correct_answers' => 2, 'total_answers' => 1])->assertStatus(422)->assertExactJson(['message' => 'Invalid answers statistics']);
            $this->travel(30)->seconds();
            $this->postJson($base.'/finish-item/'.$trainer->id, ['correct_answers' => 1, 'total_answers' => 2])->assertOk()->assertJsonPath('item.is_completed', true)->assertJsonPath('item.time_spent', 30);
            $this->postJson($base.'/finish-item/'.$trainer->id, ['correct_answers' => 1, 'total_answers' => 2])->assertStatus(422);
        }
        $this->postJson($base.'/finish')->assertOk()->assertJsonPath('session.status', false)->assertJsonPath('session.total_correct', 2)->assertJsonPath('session.total_questions', 4)->assertJsonPath('session.total_time', 60);
        $this->getJson("/api/trainer-chains/{$chain->id}/results")->assertOk()->assertJsonPath('data.chain.total_correct', 2)->assertJsonCount(2, 'data.trainers');
        $this->getJson('/api/user/trainers/statistics')->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs(User::factory()->create())->getJson('/api/user/trainers/statistics')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('trainer_chain_session_items', 2);
    }

    public function test_recommendation_blocks_cycle_without_changing_json_keys(): void
    {
        $user = User::factory()->create();
        $ids = Recommendation::factory()->count(3)->create()->modelKeys();
        $chain = TrainerChain::factory()->create(['recommendation_ids' => ['1' => [$ids[0]], '2' => [$ids[1]], '3' => [$ids[2]]]]);
        $this->actingAs($user);
        foreach ([0, 1, 2, 0] as $attempt => $block) {
            $this->getJson("/api/trainer-chains/{$chain->id}")->assertOk()->assertJsonPath('completed_count', $attempt)->assertJsonPath('recommendation_ids', [$ids[$block]]);
            TrainerChainSession::factory()->create(['user_id' => $user->id, 'trainer_chain_id' => $chain->id, 'status' => false, 'finished_at' => now()]);
        }
        $this->getJson('/api/trainer-chains')->assertOk()->assertJsonPath('data.0.completed_count', 4);
    }

    public function test_current_early_finish_behavior_is_preserved_pending_separate_fix(): void
    {
        // Characterization of the existing behavior, not a desired new business rule.
        $trainer = Trainer::factory()->create();
        $chain = TrainerChain::factory()->create(['trainers' => [$trainer->id]]);
        $this->actingAs(User::factory()->create());
        $token = $this->postJson("/api/trainer-chains/{$chain->id}/start-session")->json('session.session_token');
        $base = "/api/trainer-chains/{$chain->id}/sessions/{$token}";
        $this->postJson($base.'/start-item/'.$trainer->id)->assertOk();
        $this->postJson($base.'/finish')->assertOk()->assertJsonPath('session.status', false);
        $this->assertFalse(TrainerChainSessionItem::first()->is_completed);
    }

    public function test_inactive_chain_cannot_start_and_other_chain_cannot_use_token(): void
    {
        $chain = TrainerChain::factory()->create(['is_active' => false]);
        $this->actingAs(User::factory()->create());
        $this->postJson("/api/trainer-chains/{$chain->id}/start-session")->assertStatus(422)->assertJsonPath('message', 'Trainer chain is inactive');
        $chain->update(['is_active' => true]);
        $token = $this->postJson("/api/trainer-chains/{$chain->id}/start-session")->json('session.session_token');
        $other = TrainerChain::factory()->create();
        $this->postJson("/api/trainer-chains/{$other->id}/sessions/{$token}/finish")->assertStatus(422)->assertJsonPath('message', 'Active chain session not found');
    }
}
