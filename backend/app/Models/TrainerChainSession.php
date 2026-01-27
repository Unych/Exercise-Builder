<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TrainerChainSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'trainer_chain_id',
        'session_token',
        'started_at',
        'finished_at',
        'total_correct',
        'total_questions',
        'total_time',
        'status',
    ];

    protected $casts = [
        'started_at'      => 'datetime',
        'finished_at'     => 'datetime',
        'status'          => 'boolean',
        'total_correct'   => 'integer',
        'total_questions' => 'integer',
        'total_time'      => 'integer',
    ];

    public function chain()
    {
        return $this->belongsTo(TrainerChain::class, 'trainer_chain_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(TrainerChainSessionItem::class, 'chain_session_id');
    }

    public static function generateToken(): string
    {
        return Str::uuid()->toString();
    }

    public function isActive(): bool
    {
        return $this->status === true;
    }
}
