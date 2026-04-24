<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    protected $table = 'schools';

    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class, 'school_id');
    }
}

