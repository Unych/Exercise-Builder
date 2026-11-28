<?php

namespace Tests\Feature;

use App\Enums\TrainerType;
use App\Models\GradeRange;
use App\Models\Recommendation;
use App\Models\Trainer;
use App\Models\TrainerChain;
use App\Models\TrainerChainSession;
use App\Models\TrainerChainSessionItem;
use App\Models\User;
use App\Services\User\TrainerSubmitService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private const COUNTS = [
        GradeRange::class => 3,
        User::class => 7,
        Trainer::class => 5,
        Recommendation::class => 5,
        TrainerChain::class => 3,
        TrainerChainSession::class => 1,
        TrainerChainSessionItem::class => 2,
    ];

    public function test_demo_has_working_accounts_mechanics_and_consistent_chain_statistics(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        foreach (self::COUNTS as $model => $count) {
            $this->assertSame($count, $model::count(), $model);
        }
        foreach (['admin', 'student'] as $role) {
            $user = User::where('email', $role.'@example.test')->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertTrue($user->is_active);
            $this->assertFalse($user->is_blocked);
            $this->assertTrue(Hash::check('DemoPassword123!', $user->password));
        }

        $answers = [
            'single_choice' => ['selected_option' => 'Лягушка'],
            'dropdown' => ['answers' => [
                'хитрая' => 'хитрая', 'лесу' => 'лесу', 'пушистый хвост' => 'пушистый хвост',
                'мышами' => 'мышами', 'ночью' => 'ночью', 'хищником' => 'хищником',
            ]],
            'quiz' => ['answers' => ['В Африке' => 'В Африке']],
            'numeric' => ['answer' => 3],
            'picture_choice' => ['selected_index' => 1],
        ];
        $this->assertEqualsCanonicalizing(array_column(TrainerType::cases(), 'value'), Trainer::pluck('type')->all());
        foreach (Trainer::all() as $trainer) {
            $result = app(TrainerSubmitService::class)->submit($trainer, $answers[$trainer->type]);
            $this->assertTrue($result['is_correct'] ?? $result['is_passed'], $trainer->type);
        }

        $trainerIds = Trainer::pluck('id')->all();
        $recommendationIds = Recommendation::pluck('id')->all();
        foreach (TrainerChain::all() as $chain) {
            $this->assertNotNull($chain->gradeRange);
            $this->assertNotEmpty($chain->trainers);
            $this->assertSame([], array_diff($chain->trainers, $trainerIds));
            $this->assertSame([1, 2, 3], array_keys($chain->recommendation_ids));
            foreach ($chain->recommendation_ids as $ids) {
                $this->assertNotEmpty($ids);
                $this->assertSame([], array_diff($ids, $recommendationIds));
            }
        }

        $session = TrainerChainSession::with(['user', 'chain', 'items.trainer'])->firstOrFail();
        $this->assertSame('student@example.test', $session->user->email);
        $this->assertFalse($session->status);
        $this->assertNotNull($session->finished_at);
        $this->assertSame($session->chain->trainers, $session->items->sortBy('id')->pluck('trainer_id')->all());
        $this->assertSame($session->total_correct, $session->items->sum('correct_answers'));
        $this->assertSame($session->total_questions, $session->items->sum('total_answers'));
        $this->assertSame($session->total_time, $session->items->sum('time_spent'));
        foreach ($session->items as $item) {
            $this->assertNotNull($item->trainer);
            $this->assertTrue($item->is_completed);
            $this->assertNotNull($item->finished_at);
        }
        Storage::disk('public')->assertExists('media/demo.png');
    }

    public function test_repeated_seed_preserves_existing_passwords_states_records_and_media(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $admin->update([
            'password' => Hash::make('ChangedPassword123!'),
            'is_active' => false,
            'is_blocked' => true,
            'block_reason' => 'Keep this state',
        ]);
        User::where('email', 'student1@example.test')->firstOrFail()->update(['name' => 'Edited student']);
        Trainer::where('type', 'numeric')->firstOrFail()->update([
            'is_active' => false, 'mechanic_config' => ['correct_answer' => 99],
        ]);
        TrainerChain::where('name', 'Логика и внимание (базовый)')->firstOrFail()->update(['is_active' => false]);
        Recommendation::firstOrFail()->update(['image' => 'media/custom.png']);
        TrainerChainSession::firstOrFail()->update(['total_time' => 333]);
        TrainerChainSessionItem::firstOrFail()->update(['time_spent' => 222]);
        Storage::disk('public')->put('media/demo.png', 'Existing custom image');
        $before = $this->snapshot();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, $this->snapshot());
        $this->assertTrue(Hash::check('ChangedPassword123!', $admin->fresh()->password));
        $this->assertSame('Existing custom image', Storage::disk('public')->get('media/demo.png'));
    }

    private function snapshot(): array
    {
        $records = [];
        foreach (array_keys(self::COUNTS) as $model) {
            $records[$model] = $model::orderBy('id')->get()->map->getRawOriginal()->all();
        }

        return $records;
    }
}
