<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $table = 'students';

    protected $fillable = [
        'student_id',
        'name',
        'email',
        'school_id',
        'program_id',
        'section_id',
        'status',
    ];

    public function enrollments(): HasMany
    {
        return $this->hasMany(ClassEnrollment::class, 'student_id', 'student_id');
    }
}

