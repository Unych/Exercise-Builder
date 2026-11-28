<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeRange extends Model
{
    use HasFactory;

    protected $fillable = ['label'];

    public function chains()
    {
        return $this->hasMany(TrainerChain::class);
    }
}
