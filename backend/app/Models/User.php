<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'photo',
        'is_active',
        'is_blocked',
        'block_reason',
        'blocked_at',
        'blocked_by',
        'birthday',
        'grade_range_id',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_active'     => 'boolean',
        'is_blocked'    => 'boolean',
        'birthday'      => 'date',
        'last_login_at' => 'datetime',
    ];

    public const ROLE_ADMIN   = 'admin';
    public const ROLE_STUDENT = 'student';

    public function gradeRange()
    {
        return $this->belongsTo(GradeRange::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
