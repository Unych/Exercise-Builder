<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainerChainSessionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'chain_session_id',
        'trainer_id',
        'started_at',
        'finished_at',
        'correct_answers',
        'total_answers',
        'time_spent',
        'is_completed',
    ];

    protected $casts = [
        'started_at'       => 'datetime',
        'finished_at'      => 'datetime',
        'correct_answers'  => 'integer',
        'total_answers'    => 'integer',
        'time_spent'       => 'integer',
        'is_completed'     => 'boolean',
    ];

    public function session()
    {
        return $this->belongsTo(TrainerChainSession::class, 'chain_session_id');
    }

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function markStarted(): void
    {
        if (!$this->started_at) {
            $this->started_at = now();
            $this->save();
        }
    }

    public function markFinished(): void
    {
        if (!$this->finished_at) {
            $this->finished_at = now();
        }

        $this->is_completed = true;
        $this->save();
    }

    public function isDone(): bool
    {
        return $this->is_completed === true;
    }
}
