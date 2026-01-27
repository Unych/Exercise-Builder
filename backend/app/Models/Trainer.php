<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trainer extends Model
{
    use HasFactory;

    // категории тренажеров
    const CATEGORY_CONCEPTUAL    = 'conceptual_thinking';
    const CATEGORY_LOGICAL       = 'logical_thinking';
    const CATEGORY_COMPREHENSION = 'comprehension';
    const CATEGORY_CALCULATION   = 'calculation';
    const CATEGORY_ATTENTION     = 'attention';

    // механики
    const TYPE_SINGLE_CHOICE  = 'single_choice';
    const TYPE_DROPDOWN       = 'dropdown';
    const TYPE_QUIZ           = 'quiz';
    const TYPE_NUMERIC        = 'numeric';
    const TYPE_PICTURE_CHOICE = 'picture_choice';

    protected $fillable = [
        'name',
        'description',
        'type',
        'category',
        'is_active',
        'icon',
        'image',
        'video',
        'audio',
        'instructions',
        'mechanic_config',
        'timer',
    ];

    protected $casts = [
        'is_active'       => 'boolean',
        'mechanic_config' => 'array',
        'timer'           => 'boolean',
    ];

    public function isCompletedByUser(?int $userId): bool
    {
        if (!$userId) {
            return false;
        }

        try {
            return TrainerChainSessionItem::query()
                ->where('trainer_id', $this->id)
                ->where('is_completed', true)
                ->whereHas('session', static function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                })
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->isCompletedByUser(auth()->id());
    }

    public static function getAvailableTypes(): array
    {
        return [
            self::TYPE_SINGLE_CHOICE,
            self::TYPE_DROPDOWN,
            self::TYPE_QUIZ,
            self::TYPE_NUMERIC,
            self::TYPE_PICTURE_CHOICE,
        ];
    }

    public static function getTypeLabels(): array
    {
        return [
            self::TYPE_SINGLE_CHOICE  => 'Один вариант ответа',
            self::TYPE_DROPDOWN       => 'Выпадающий список',
            self::TYPE_QUIZ           => 'Тест',
            self::TYPE_NUMERIC        => 'Числовой ответ',
            self::TYPE_PICTURE_CHOICE => 'Выбор изображения',
        ];
    }

    public static function getTypeLabel(?string $type): string
    {
        return self::getTypeLabels()[$type] ?? $type ?? '';
    }

}
