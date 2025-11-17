<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InteractiveQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'video_id',
        'question_text',
        'time_seconds',
        'options',
        'correct_option_index',
    ];

    protected $casts = [
        'options' => 'array',
    ];

    public function video()
    {
        return $this->belongsTo(Video::class);
    }
}