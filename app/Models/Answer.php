<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Answer extends Model
{
    /** @use HasFactory<\Database\Factories\AnswerFactory> */
    use HasFactory;

    public $fillable = [
        'attempt_id',
        'question_id',
        'option_id'
    ];

    // relationships 
    // question
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
    // option
    public function option(): BelongsTo
    {
        return $this->belongsTo(Option::class);
    }


    // attempt
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }
}
