<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainerChain extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'trainers',
        'grade_range_id',
        'recommendation_ids',
        'is_active',
    ];

    protected $casts = [
        'trainers'           => 'array',
        'recommendation_ids' => 'array',
        'is_active'          => 'boolean',
    ];

    protected $hidden = [
        'grade_range_id',
    ];

    protected $appends = [
        'grade_range_label',
        'trainers_detail',
    ];

    public function gradeRange()
    {
        return $this->belongsTo(GradeRange::class);
    }

    public function getGradeRangeLabelAttribute()
    {
        return $this->gradeRange?->label;
    }

    public function getTrainersDetailAttribute(): array
    {
        $trainerIds = $this->trainers ?? [];
        $userId     = auth()->id();

        if (empty($trainerIds)) {
            return [];
        }

        // Находим ID тренажёров, которые пользователь уже прошёл в рамках цепочек
        $completedIds = [];
        if ($userId) {
            try {
                $completedIds = TrainerChainSessionItem::query()
                    ->where('is_completed', true)
                    ->whereIn('trainer_id', $trainerIds)
                    ->whereHas('session', static function ($query) use ($userId) {
                        $query->where('user_id', $userId);
                    })
                    ->pluck('trainer_id')
                    ->all();
            } catch (\Throwable $e) {
                $completedIds = [];
            }
        }

        // Собираем информацию по каждому тренажёру
        $trainers = Trainer::query()
            ->whereIn('id', $trainerIds)
            ->get();

        return $trainers->map(function ($trainer) use ($completedIds) {
            return [
                'id'           => $trainer->id,
                'name'         => $trainer->name,
                'is_completed' => in_array($trainer->id, $completedIds, true),
            ];
        })->toArray();
    }
}
