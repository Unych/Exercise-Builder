<?php

namespace App\Services\User;

use App\Models\Trainer;
use App\Exceptions\MechanicException;

class TrainerSubmitService
{

    public function submit(Trainer $trainer, array $data): array
    {
        return match ($trainer->type) {
            Trainer::TYPE_SINGLE_CHOICE  => $this->handleSingleChoice($trainer, $data),
            Trainer::TYPE_DROPDOWN       => $this->handleDropdown($trainer, $data),
            Trainer::TYPE_QUIZ           => $this->handleQuiz($trainer, $data),
            Trainer::TYPE_NUMERIC        => $this->handleNumeric($trainer, $data),
            Trainer::TYPE_PICTURE_CHOICE => $this->handlePictureChoice($trainer, $data),

            default => throw new MechanicException('Unsupported trainer mechanic.'),
        };
    }

    private function handleSingleChoice(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (!isset($config['options']) || !is_array($config['options'])) {
            throw new MechanicException("Single choice mechanic: 'options' block missing or invalid.");
        }

        if (
            !isset($config['feedback']['correct']) ||
            !isset($config['feedback']['incorrect'])
        ) {
            throw new MechanicException("Single choice mechanic: feedback block missing.");
        }

        $options = collect($config['options']);

        $correctOptions = $options->where('is_correct', true);

        if ($correctOptions->count() === 0) {
            throw new MechanicException("Single choice mechanic: no correct option provided.");
        }

        if ($correctOptions->count() > 1) {
            throw new MechanicException("Single choice mechanic: multiple correct answers are not allowed.");
        }

        $correctLabel = $correctOptions->first()['label'] ?? null;

        if (!$correctLabel) {
            throw new MechanicException("Single choice mechanic: correct option missing label.");
        }

        if (!isset($data['selected_option']) || !is_string($data['selected_option'])) {
            throw new MechanicException("Single choice mechanic: 'selected_option' must be provided.");
        }

        $normalize = fn(string $v) => trim(mb_strtolower($v));

        $userAnswer = $normalize($data['selected_option']);

        $exists = $options->contains(fn($opt) =>
            isset($opt['label']) &&
            $normalize($opt['label']) === $userAnswer
        );

        if (!$exists) {
            throw new MechanicException("Single choice mechanic: selected option is not valid.");
        }

        $isCorrect = $normalize($correctLabel) === $userAnswer;

        return [
            'is_correct'     => $isCorrect,
            'correct_option' => $correctLabel,
            'feedback'       => $config['feedback'][$isCorrect ? 'correct' : 'incorrect']
        ];
    }

    private function handleDropdown(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (!isset($config['parsed_blocks']) || !is_array($config['parsed_blocks'])) {
            throw new MechanicException("Dropdown mechanic: invalid mechanic_config.");
        }

        if (!isset($data['answers']) || !is_array($data['answers'])) {
            throw new MechanicException("Dropdown mechanic: 'answers' must be an object.");
        }

        $blocks  = $config['parsed_blocks'];
        $answers = $data['answers'];

        $total = 0;
        $correctCount = 0;
        $correctValues = [];

        foreach ($blocks as $block) {

            if (!isset($block['correct'])) {
                continue;
            }

            $total++;

            $correct = $block['correct'];
            $options = $block['options'] ?? [];

            if (!is_string($correct) || empty($options)) {
                throw new MechanicException("Dropdown mechanic: invalid block structure.");
            }

            $correctValues[] = $correct;

            if (!array_key_exists($correct, $answers)) {
                continue;
            }

            $userAnswer = $answers[$correct];

            // Validate option
            if (!in_array($userAnswer, $options, true)) {
                continue;
            }

            if ($userAnswer === $correct) {
                $correctCount++;
            }
        }

        return [
            'correct_count' => $correctCount,
            'total'         => $total,
            'is_passed'     => ($total > 0 && $correctCount === $total),
            'feedback'      => implode('; ', $correctValues)
        ];
    }

    private function handleQuiz(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (!isset($config['parsed_blocks']) || !is_array($config['parsed_blocks'])) {
            throw new MechanicException("Quiz mechanic: invalid mechanic_config.");
        }

        if (!isset($data['answers']) || !is_array($data['answers'])) {
            throw new MechanicException("Quiz mechanic: 'answers' must be an object.");
        }

        $blocks = $config['parsed_blocks'];

        $question = collect($blocks)->firstWhere('correct');

        if (!$question) {
            throw new MechanicException("Quiz mechanic: no question found.");
        }

        $correct = $question['correct'];
        $options = $question['options'] ?? [];

        if (empty($options)) {
            throw new MechanicException("Quiz mechanic: options list missing.");
        }

        if (!array_key_exists($correct, $data['answers'])) {
            return [
                'correct_count' => 0,
                'total'         => 1,
                'is_passed'     => false,
                'feedback'      => $correct
            ];
        }

        $userAnswer = $data['answers'][$correct];

        if (!in_array($userAnswer, $options, true)) {
            return [
                'correct_count' => 0,
                'total'         => 1,
                'is_passed'     => false,
                'feedback'      => $correct
            ];
        }

        $isCorrect = $userAnswer === $correct;

        return [
            'correct_count' => $isCorrect ? 1 : 0,
            'total'         => 1,
            'is_passed'     => $isCorrect,
            'feedback'      => $correct
        ];
    }

    private function handleNumeric(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (!isset($config['correct_answer'])) {
            throw new MechanicException("Numeric mechanic: 'correct_answer' missing.");
        }

        if (!array_key_exists('answer', $data)) {
            throw new MechanicException("Numeric mechanic: 'answer' is required.");
        }

        $userAnswer = $data['answer'];
        $correct = $config['correct_answer'];

        if (!is_numeric($userAnswer)) {
            throw new MechanicException("Numeric mechanic: answer must be a number.");
        }

        $isCorrect = ((float)$userAnswer === (float)$correct);

        return [
            'is_correct'     => $isCorrect,
            'correct_answer' => $correct,
            'feedback'       => (string)$correct
        ];
    }

    private function handlePictureChoice(Trainer $trainer, array $data): array
    {
        $config = $trainer->mechanic_config;

        if (!isset($config['elements']) || !is_array($config['elements'])) {
            throw new MechanicException("Picture choice mechanic: 'elements' missing.");
        }

        if (!array_key_exists('selected_index', $data)) {
            throw new MechanicException("Picture choice mechanic: 'selected_index' is required.");
        }

        $index = $data['selected_index'];

        if (!is_int($index)) {
            throw new MechanicException("Picture choice mechanic: 'selected_index' must be an integer.");
        }

        $elements = $config['elements'];

        if (!array_key_exists($index, $elements)) {
            throw new MechanicException("Picture choice mechanic: element does not exist.");
        }

        $selected = $elements[$index];
        $isCorrect = ($selected['is_correct'] ?? false) === true;

        return [
            'is_correct' => $isCorrect
        ];
    }
}
