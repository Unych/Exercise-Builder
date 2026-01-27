<?php

namespace Database\Seeders;

use App\Models\Trainer;
use Illuminate\Database\Seeder;

class TrainerSeeder extends Seeder
{
    public function run(): void
    {
        $trainers = [

            [
                'name'        => 'Single Choice -  Тест с единственным выбором',
                'description' => 'Simple single-choice question.',
                'type'        => Trainer::TYPE_SINGLE_CHOICE,
                'category'    => Trainer::CATEGORY_CONCEPTUAL,
                'is_active'   => true,
                'timer'       => false,
                'icon'        => 'icons/single_choice.svg',
                'image'       => 'trainers/single_choice.jpg',
                'video'       => null,
                'audio'       => null,
                'instructions'=> 'Choose the correct answer.',
                'mechanic_config' => [
                    'options' => [
                        [
                            'label'      => 'Окунь',
                            'image'      => '/media/fish1.png',
                            'is_correct' => false
                        ],
                        [
                            'label'      => 'Лягушка',
                            'image'      => '/media/frog.png',
                            'is_correct' => true
                        ],
                        [
                            'label'      => 'Карась',
                            'image'      => '/media/fish2.png',
                            'is_correct' => false
                        ],
                        [
                            'label'      => 'Щука',
                            'image'      => '/media/fish3.png',
                            'is_correct' => false
                        ]
                    ],
                    'feedback' => [
                        'correct'   => 'Лягушка — единственная, кто относится к земноводным. Остальные — рыбы.',
                        'incorrect' => 'Правильный ответ — Лягушка. Остальные варианты — рыбы, а Лягушка относится к земноводным.'
                    ]
                ],
            ],

            [
                'name'        => 'Dropdown — Лиса (Полный текст)',
                'description' => 'Текст с несколькими выпадающими списками.',
                'type'        => Trainer::TYPE_DROPDOWN,
                'category'    => Trainer::CATEGORY_LOGICAL,
                'is_active'   => true,
                'timer'       => false,
                'icon'        => 'icons/dropdown.svg',
                'image'       => 'trainers/dropdown_full.jpg',
                'instructions'=> 'Выберите правильные слова в каждом месте текста.',

                'mechanic_config' => [
                    'raw_text' =>
                        "Лиса — это [хитрая | глупая, медленная], "
                        . "живёт обычно в [лесу | пустыне, тундре], "
                        . "имеет [пушистый хвост | короткий хвост, без хвоста], "
                        . "питается [мышами | травой, рыбой], "
                        . "охотится чаще всего [ночью | утром, днём], "
                        . "и является [хищником | травоядным, всеядным].",

                    'parsed_blocks' => [
                        [
                            'text_before' => "Лиса — это ",
                            'options'     => ["хитрая", "глупая", "медленная"],
                            'correct'     => "хитрая",
                        ],
                        [
                            'text_before' => ", живёт обычно в ",
                            'options'     => ["лесу", "пустыне", "тундре"],
                            'correct'     => "лесу",
                        ],
                        [
                            'text_before' => ", имеет ",
                            'options'     => ["пушистый хвост", "короткий хвост", "без хвоста"],
                            'correct'     => "пушистый хвост",
                        ],
                        [
                            'text_before' => ", питается ",
                            'options'     => ["мышами", "травой", "рыбой"],
                            'correct'     => "мышами",
                        ],
                        [
                            'text_before' => ", охотится чаще всего ",
                            'options'     => ["ночью", "утром", "днём"],
                            'correct'     => "ночью",
                        ],
                        [
                            'text_before' => ", и является ",
                            'options'     => ["хищником", "травоядным", "всеядным"],
                            'correct'     => "хищником",
                        ],
                        [
                            'text_after' => "."
                        ]
                    ]
                ]
            ],

            [
                'name'        => 'Quiz — Жирафы (Один вопрос)',
                'description' => 'Один вопрос с выбором ответа.',
                'type'        => Trainer::TYPE_QUIZ,
                'category'    => Trainer::CATEGORY_COMPREHENSION,
                'is_active'   => true,
                'timer'       => false,
                'icon'        => 'icons/quiz.svg',
                'image'       => 'trainers/quiz_single.jpg',
                'instructions'=> 'Выберите правильный ответ.',

                'mechanic_config' => [
                    'raw_text' =>
                        "Где живут жирафы? "
                        . "[В Африке | В Арктике, В Европе, В Австралии]",

                    'parsed_blocks' => [
                        [
                            'text_before' => "Где живут жирафы? ",
                            'options'     => ["В Африке", "В Арктике", "В Европе", "В Австралии"],
                            'correct'     => "В Африке"
                        ],
                        [
                            'text_after' => ""
                        ]
                    ]
                ]
            ],

            [
                'name'        => 'Numeric — Сложение',
                'description' => 'Вставьте число, чтобы пример стал правильным',
                'type'        => Trainer::TYPE_NUMERIC,
                'category'    => Trainer::CATEGORY_LOGICAL,
                'is_active'   => true,
                'timer'       => false,
                'icon'        => 'icons/numeric.svg',
                'image'       => 'trainers/numeric.jpg',
                'instructions'=> 'Введите недостающее число.',

                'mechanic_config' => [
                    'question_text' => 'Впишите число, чтобы пример стал правильным',
                    'expression'    => 'X + 2 = 5',
                    'missing_part'  => 'left_operand',
                    'correct_answer'=> 3,
                    'operation'     => '+'
                ]
            ],

            [
                'name'        => 'Picture Choice — Насекомые',
                'description' => 'Выберите правильную картинку.',
                'type'        => Trainer::TYPE_PICTURE_CHOICE,
                'category'    => Trainer::CATEGORY_ATTENTION,
                'is_active'   => true,
                'timer'       => false,
                'icon'        => 'icons/picture_choice.svg',
                'image'       => 'trainers/picture_choice.jpg',
                'instructions'=> 'Нажмите на правильную картинку.',

                'mechanic_config' => [
                    'grid_size' => [10, 10],
                    'elements' => [
                        [ "image" => "/img/bug1.png", "is_correct" => false ],
                        [ "image" => "/img/bug2.png", "is_correct" => true ],
                        [ "image" => "/img/bug3.png", "is_correct" => false ]
                    ]
                ]
            ]

        ];

        foreach ($trainers as $trainerData) {
            Trainer::updateOrCreate(
                ['name' => $trainerData['name']],
                $trainerData
            );
        }
    }
}
