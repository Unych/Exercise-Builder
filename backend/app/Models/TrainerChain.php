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
        'trainers' => 'array',
        'recommendation_ids' => 'array',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'grade_range_id',
    ];

    public function gradeRange()
    {
        return $this->belongsTo(GradeRange::class);
    }
}
