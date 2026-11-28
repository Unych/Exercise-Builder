<?php

namespace Tests\Feature;

use App\Models\Trainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MechanicContractTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('answers')]
    public function test_mechanic_response_contract(string $type, array $config, array $answer, int $status, array $expected): void
    {
        $trainer = Trainer::factory()->create(['type' => $type, 'mechanic_config' => $config]);
        $this->actingAs(User::factory()->create())
            ->postJson("/api/trainers/{$trainer->id}/submit", $answer)
            ->assertStatus($status)->assertExactJson($expected);
    }

    public static function answers(): array
    {
        $single = ['options' => [['label' => 'Yes', 'is_correct' => true], ['label' => 'No', 'is_correct' => false]], 'feedback' => ['correct' => 'right', 'incorrect' => 'wrong']];
        $blocks = ['parsed_blocks' => [['options' => ['A', 'B'], 'correct' => 'A']]];

        return [
            'single normalized' => ['single_choice', $single, ['selected_option' => ' YES '], 200, ['is_correct' => true, 'correct_option' => 'Yes', 'feedback' => 'right']],
            'single wrong' => ['single_choice', $single, ['selected_option' => 'No'], 200, ['is_correct' => false, 'correct_option' => 'Yes', 'feedback' => 'wrong']],
            'single missing' => ['single_choice', $single, [], 422, ['message' => "Single choice mechanic: 'selected_option' must be provided."]],
            'single invalid option' => ['single_choice', $single, ['selected_option' => 'other'], 422, ['message' => 'Single choice mechanic: selected option is not valid.']],
            'single invalid config' => ['single_choice', [], [], 422, ['message' => "Single choice mechanic: 'options' block missing or invalid."]],
            'dropdown right' => ['dropdown', $blocks, ['answers' => ['A' => 'A']], 200, ['correct_count' => 1, 'total' => 1, 'is_passed' => true, 'feedback' => 'A']],
            'dropdown wrong' => ['dropdown', $blocks, ['answers' => ['A' => 'B']], 200, ['correct_count' => 0, 'total' => 1, 'is_passed' => false, 'feedback' => 'A']],
            'dropdown empty' => ['dropdown', $blocks, ['answers' => []], 200, ['correct_count' => 0, 'total' => 1, 'is_passed' => false, 'feedback' => 'A']],
            'dropdown missing' => ['dropdown', $blocks, [], 422, ['message' => "Dropdown mechanic: 'answers' must be an object."]],
            'dropdown config' => ['dropdown', [], [], 422, ['message' => 'Dropdown mechanic: invalid mechanic_config.']],
            'quiz right' => ['quiz', $blocks, ['answers' => ['A' => 'A']], 200, ['correct_count' => 1, 'total' => 1, 'is_passed' => true, 'feedback' => 'A']],
            'quiz invalid option' => ['quiz', $blocks, ['answers' => ['A' => 'X']], 200, ['correct_count' => 0, 'total' => 1, 'is_passed' => false, 'feedback' => 'A']],
            'quiz no answer' => ['quiz', $blocks, ['answers' => []], 200, ['correct_count' => 0, 'total' => 1, 'is_passed' => false, 'feedback' => 'A']],
            'quiz config' => ['quiz', [], [], 422, ['message' => 'Quiz mechanic: invalid mechanic_config.']],
            'numeric string' => ['numeric', ['correct_answer' => 3], ['answer' => '3.0'], 200, ['is_correct' => true, 'correct_answer' => 3, 'feedback' => '3']],
            'numeric wrong' => ['numeric', ['correct_answer' => 3], ['answer' => 4], 200, ['is_correct' => false, 'correct_answer' => 3, 'feedback' => '3']],
            'numeric null' => ['numeric', ['correct_answer' => 3], ['answer' => null], 422, ['message' => 'Numeric mechanic: answer must be a number.']],
            'numeric missing' => ['numeric', ['correct_answer' => 3], [], 422, ['message' => "Numeric mechanic: 'answer' is required."]],
            'numeric config' => ['numeric', [], [], 422, ['message' => "Numeric mechanic: 'correct_answer' missing."]],
            'picture right' => ['picture_choice', ['elements' => [['is_correct' => true]]], ['selected_index' => 0], 200, ['is_correct' => true]],
            'picture wrong' => ['picture_choice', ['elements' => [['is_correct' => false]]], ['selected_index' => 0], 200, ['is_correct' => false]],
            'picture index string' => ['picture_choice', ['elements' => [['is_correct' => true]]], ['selected_index' => '0'], 422, ['message' => "Picture choice mechanic: 'selected_index' must be an integer."]],
            'picture index absent' => ['picture_choice', ['elements' => []], ['selected_index' => 0], 422, ['message' => 'Picture choice mechanic: element does not exist.']],
            'picture config' => ['picture_choice', [], [], 422, ['message' => "Picture choice mechanic: 'elements' missing."]],
            'single missing feedback' => ['single_choice', ['options' => []], [], 422, ['message' => 'Single choice mechanic: feedback block missing.']],
            'single multiple correct' => ['single_choice', ['options' => [['label' => 'A', 'is_correct' => true], ['label' => 'B', 'is_correct' => true]], 'feedback' => $single['feedback']], [], 422, ['message' => 'Single choice mechanic: multiple correct answers are not allowed.']],
            'dropdown invalid answers' => ['dropdown', $blocks, ['answers' => 'A'], 422, ['message' => "Dropdown mechanic: 'answers' must be an object."]],
            'dropdown malformed block' => ['dropdown', ['parsed_blocks' => [['correct' => 3, 'options' => ['A']]]], ['answers' => []], 422, ['message' => 'Dropdown mechanic: invalid block structure.']],
            'quiz no question' => ['quiz', ['parsed_blocks' => []], ['answers' => []], 422, ['message' => 'Quiz mechanic: no question found.']],
            'quiz invalid answers' => ['quiz', $blocks, ['answers' => 'A'], 422, ['message' => "Quiz mechanic: 'answers' must be an object."]],
            'picture missing index' => ['picture_choice', ['elements' => []], [], 422, ['message' => "Picture choice mechanic: 'selected_index' is required."]],
            'unknown mechanic' => ['unknown', [], [], 422, ['message' => 'Unsupported trainer mechanic.']],
        ];
    }
}
