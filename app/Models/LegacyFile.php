<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LegacyFile extends Model
{
    protected $table = 'files';

    protected $fillable = [
        'program_id',
        'user_id',
        'user_type',
        'file_name',
        'file_path',
        'status',
        'is_archived',
        'ay_id',
        'uploaded_at',
    ];

    public $timestamps = false;

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }
}

