<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reminder extends Model
{
    protected $fillable = [
        'user_id', 'title', 'description', 'reminder_date', 'reminder_time', 'color', 'is_completed'
    ];
    
    protected $casts = [
        'reminder_date' => 'datetime',
        'reminder_time' => 'datetime',
        'is_completed' => 'boolean',
    ];
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}