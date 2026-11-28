<?php

namespace App\Enums;

enum TrainerType: string
{
    case SingleChoice = 'single_choice';
    case Dropdown = 'dropdown';
    case Quiz = 'quiz';
    case Numeric = 'numeric';
    case PictureChoice = 'picture_choice';

    public function label(): string
    {
        return match ($this) {
            self::SingleChoice => 'Один вариант ответа',
            self::Dropdown => 'Выпадающий список',
            self::Quiz => 'Тест',
            self::Numeric => 'Числовой ответ',
            self::PictureChoice => 'Выбор изображения',
        };
    }
}
