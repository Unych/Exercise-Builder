<?php

namespace App\Models;

use App\Enums\TrainerType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trainer extends Model
{
    use HasFactory;

    const CATEGORY_CONCEPTUAL = 'conceptual_thinking';

    const CATEGORY_LOGICAL = 'logical_thinking';

    const CATEGORY_COMPREHENSION = 'comprehension';

    const CATEGORY_ATTENTION = 'attention';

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
        'is_active' => 'boolean',
        'mechanic_config' => 'array',
        'timer' => 'boolean',
        'is_completed' => 'boolean',
    ];

    public function sessionItems(): HasMany
    {
        return $this->hasMany(TrainerChainSessionItem::class);
    }

    public static function getTypeLabels(): array
    {
        $labels = [];
        foreach (TrainerType::cases() as $type) {
            $labels[$type->value] = $type->label();
        }

        return $labels;
    }

    public static function getTypeLabel(?string $type): string
    {
        return self::getTypeLabels()[$type] ?? $type ?? '';
    }
}
