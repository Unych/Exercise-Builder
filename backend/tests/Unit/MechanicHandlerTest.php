<?php

namespace Tests\Unit;

use App\Enums\TrainerType;
use App\Models\Trainer;
use App\Services\User\TrainerSubmitService;
use PHPUnit\Framework\TestCase;

class MechanicHandlerTest extends TestCase
{
    public function test_handlers_run_without_a_database_or_http_application(): void
    {
        $service = new TrainerSubmitService;
        $trainer = new Trainer(['type' => TrainerType::Numeric->value, 'mechanic_config' => ['correct_answer' => '3']]);
        $this->assertSame(['is_correct' => true, 'correct_answer' => '3', 'feedback' => '3'], $service->submit($trainer, ['answer' => 3]));
        $this->assertSame('unknown', Trainer::getTypeLabel('unknown'));
        $this->assertSame('', Trainer::getTypeLabel(null));
        $this->assertSame('Числовой ответ', Trainer::getTypeLabel('numeric'));
    }
}
