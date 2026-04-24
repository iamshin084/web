<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    protected $table = 'schedules';

    protected $fillable = [
        'faculty_id',
        'school_id',
        'program_id',
        'subject_id',
        'section_id',
        'semester',
        'day',
        'time_start',
        'time_end',
        'room',
        'status',
    ];

    public function enrollments(): HasMany
    {
        return $this->hasMany(ClassEnrollment::class, 'schedule_id');
    }
}

