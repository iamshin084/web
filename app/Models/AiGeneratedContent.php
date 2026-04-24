<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiGeneratedContent extends Model
{
    protected $table = 'ai_generated_content';

    protected $fillable = [
        'faculty_id',
        'student_id',
        'schedule_id',
        'content_type',
        'source_text',
        'generated_content',
        'status',
        'faculty_feedback',
        'faculty_modified_content',
        'reviewed_at',
    ];
}

