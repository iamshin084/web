<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacultyAssignment extends Model
{
    protected $table = 'faculty_assignments';

    protected $fillable = [
        'faculty_id',
        'school_id',
        'program_id',
        'subject_id',
        'academic_year_id',
        'status',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }
}

