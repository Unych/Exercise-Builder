<?php

namespace Tests\Feature;

use App\Models\GradeRange;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ListQueryTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_queries_and_completion_are_scoped_to_the_current_user(): void
    {
        $user = User::factory()->create();
        $trainers = Trainer::factory()->count(20)->create();
        $grade = GradeRange::factory()->create();
        TrainerChain::factory()->count(20)->create(['grade_range_id' => $grade->id]);
        $session = TrainerChainSession::factory()->create(['user_id' => $user->id]);
        TrainerChainSessionItem::factory()->create(['chain_session_id' => $session->id, 'trainer_id' => $trainers[0]->id, 'is_completed' => true]);
        TrainerChainSessionItem::factory()->create(['chain_session_id' => $session->id, 'trainer_id' => $trainers[1]->id, 'is_completed' => false]);
        $otherUser = User::factory()->create();
        $otherSession = TrainerChainSession::factory()->create(['user_id' => $otherUser->id]);
        TrainerChainSessionItem::factory()->create(['chain_session_id' => $otherSession->id, 'trainer_id' => $trainers[2]->id, 'is_completed' => true]);
        $this->actingAs($user);
        foreach (['trainers', 'trainer-chains'] as $route) {
            $counts = [];
            foreach ([1, 20] as $size) {
                DB::enableQueryLog();
                DB::flushQueryLog();
                $response = $this->getJson('/api/'.$route.'?limit='.$size)->assertOk()->assertJsonCount($size, 'data');
                $counts[] = count(DB::getQueryLog());
                DB::disableQueryLog();
                if ($route === 'trainers' && $size === 20) {
                    $flags = collect($response->json('data'))->pluck('is_completed', 'id');
                    $this->assertTrue($flags[$trainers[0]->id]);
                    $this->assertFalse($flags[$trainers[1]->id]);
                    $this->assertFalse($flags[$trainers[2]->id]);
                    $this->assertSame(1, $flags->filter()->count());
                }
            }
            fwrite(STDERR, "\n{$route} queries (1,20): ".implode(',', $counts)."\n");
            $this->assertSame($counts[0], $counts[1], 'Page size must not cause per-item queries');
        }
        $this->getJson('/api/trainers/'.$trainers[0]->id)->assertOk()->assertJsonPath('data.is_completed', true);
        $this->getJson('/api/trainers/'.$trainers[1]->id)->assertOk()->assertJsonPath('data.is_completed', false);
        $this->getJson('/api/trainers/'.$trainers[2]->id)->assertOk()->assertJsonPath('data.is_completed', false);
        $this->getJson('/api/trainers?limit=20&page=2')->assertOk()->assertJsonPath('data', []);
        $this->actingAs($otherUser);
        $response = $this->getJson('/api/trainers?limit=20')->assertOk();
        $flags = collect($response->json('data'))->pluck('is_completed', 'id');
        $this->assertFalse($flags[$trainers[0]->id]);
        $this->assertTrue($flags[$trainers[2]->id]);
        $this->getJson('/api/trainers/'.$trainers[0]->id)->assertOk()->assertJsonPath('data.is_completed', false);
        $this->getJson('/api/trainers/'.$trainers[2]->id)->assertOk()->assertJsonPath('data.is_completed', true);
        $this->actingAs(User::factory()->create());
        $response = $this->getJson('/api/trainers?limit=20')->assertOk();
        $this->assertSame(0, collect($response->json('data'))->where('is_completed', true)->count());
    }

    public function test_completion_read_failure_preserves_catalog_and_detail_responses(): void
    {
        $user = User::factory()->create();
        $trainers = Trainer::factory()->count(2)->create();
        $session = TrainerChainSession::factory()->create(['user_id' => $user->id]);
        foreach ($trainers as $trainer) {
            TrainerChainSessionItem::factory()->create([
                'chain_session_id' => $session->id,
                'trainer_id' => $trainer->id,
                'is_completed' => true,
            ]);
        }
        $this->actingAs($user);
        $failCompletionReads = true;
        $attempts = 0;
        DB::connection()->beforeExecuting(function (string $query) use (&$failCompletionReads, &$attempts): void {
            if ($failCompletionReads && str_contains($query, 'trainer_chain_session_items')) {
                $attempts++;
                throw new RuntimeException('Completion storage unavailable');
            }
        });

        try {
            $response = $this->getJson('/api/trainers?limit=20')->assertOk()->assertJsonCount(2, 'data');
            $this->assertSame([false, false], array_column($response->json('data'), 'is_completed'));
            $this->assertSame(1, $attempts, 'Failed preloading must not trigger per-trainer queries');
            $this->getJson('/api/trainers/'.$trainers[0]->id)->assertOk()->assertJsonPath('data.is_completed', false);
            $this->assertSame(2, $attempts);
        } finally {
            $failCompletionReads = false;
        }

        $response = $this->getJson('/api/trainers?limit=20')->assertOk();
        $this->assertSame([true, true], array_column($response->json('data'), 'is_completed'));
        $this->getJson('/api/trainers/'.$trainers[0]->id)->assertOk()->assertJsonPath('data.is_completed', true);
    }
}
