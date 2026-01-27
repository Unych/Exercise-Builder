<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeRange extends Model
{
    protected $fillable = ['label'];

    public function chains()
    {
        return $this->hasMany(TrainerChain::class);
    }
}
