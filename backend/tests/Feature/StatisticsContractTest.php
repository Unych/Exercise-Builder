<?php

namespace Tests\Feature;

use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class StatisticsContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_statistics_and_downloads_contain_completed_results(): void
    {
        $student = User::factory()->create(['name' => 'Contract student']);
        $trainer = Trainer::factory()->create(['name' => 'Contract numeric']);
        $chain = TrainerChain::factory()->create(['name' => 'Contract chain', 'trainers' => [$trainer->id]]);
        $session = TrainerChainSession::factory()->create(['user_id' => $student->id, 'trainer_chain_id' => $chain->id, 'status' => false, 'finished_at' => now(), 'total_time' => 120]);
        TrainerChainSessionItem::factory()->create(['chain_session_id' => $session->id, 'trainer_id' => $trainer->id, 'is_completed' => true, 'finished_at' => now(), 'correct_answers' => 3, 'total_answers' => 4, 'time_spent' => 120]);
        $this->actingAs(User::factory()->admin()->create());
        $this->getJson('/api/admin/statistics/trainer-chains?limit=1')->assertOk()->assertJsonPath('pagination.per_page', 1)->assertJsonPath('data.0.student_name', 'Contract student')->assertJsonPath('data.0.total_time', 120);
        $this->getJson('/api/admin/statistics/trainer-chains?limit=51')->assertStatus(422);
        $this->getJson("/api/admin/trainers/{$trainer->id}/stats")->assertOk()->assertJsonPath('user_stats.0.sessions_count', 1)->assertJsonPath('user_stats.0.best_score', 3)->assertJsonPath('user_stats.0.average_score', 0.75);
        foreach (['csv', 'excel'] as $format) {
            $response = $this->getJson('/api/admin/statistics/trainer-chains/export?format='.$format)->assertOk();
            $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
            $file = $response->baseResponse->getFile()->getPathname();
            $sheet = IOFactory::load($file)->getActiveSheet()->toArray();
            $this->assertSame('Ученик', $sheet[0][1]);
            $this->assertSame('Contract student', $sheet[1][1]);
            $this->assertSame('Contract numeric', $sheet[1][4]);
            $this->assertSame('Числовой ответ', $sheet[1][5]);
            $this->assertStringContainsString($format === 'csv' ? '.csv' : '.xlsx', $response->headers->get('Content-Disposition'));
            $this->assertEquals(3, $sheet[1][7]);
            $this->assertEquals(2, $sheet[1][9]);
        }
        $this->getJson('/api/admin/statistics/trainer-chains/export?format=pdf')->assertStatus(422);
    }

    public function test_empty_statistics_exports_contain_only_headings(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->getJson('/api/admin/statistics/trainer-chains')->assertOk()->assertJsonCount(0, 'data');
        foreach (['csv', 'excel'] as $format) {
            $response = $this->getJson('/api/admin/statistics/trainer-chains/export?format='.$format)->assertOk();
            $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray();
            $this->assertCount(1, $sheet);
            $this->assertSame('Ученик', $sheet[0][1]);
        }
    }

    public function test_statistics_preserve_a_nullable_grade_relation(): void
    {
        $chain = TrainerChain::factory()->create(['grade_range_id' => null]);
        $session = TrainerChainSession::factory()->create(['trainer_chain_id' => $chain->id, 'status' => false, 'finished_at' => now()]);
        TrainerChainSessionItem::factory()->create(['chain_session_id' => $session->id, 'is_completed' => true, 'finished_at' => now()]);
        $this->actingAs(User::factory()->admin()->create());
        $this->getJson('/api/admin/statistics/trainer-chains')->assertOk()->assertJsonPath('data.0.grade_range', null);
        $response = $this->getJson('/api/admin/statistics/trainer-chains/export?format=excel')->assertOk();
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet()->toArray();
        $this->assertNull($sheet[1][3]);
    }
}
