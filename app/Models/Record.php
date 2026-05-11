<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Record extends Model
{
    protected $fillable = [
        'title',
        'content',
        'optimized_content',
        'ai_feedback',
        'status',
    ];
}
