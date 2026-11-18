<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    /** @use HasFactory<\Database\Factories\QuestionFactory> */
    use HasFactory;

    public $fillable = [
        'cbt_id',
        'question',
        'mark'
    ];

    // relationships
    // options
    public function options(): HasMany
    {
        return $this->hasMany(Option::class);
    }
    // cbt
    public function cbt(): BelongsTo
    {
        return $this->belongsTo(Cbt::class);
    }
}
