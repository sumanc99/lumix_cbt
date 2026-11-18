<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attempt extends Model
{
    /** @use HasFactory<\Database\Factories\AttemptFactory> */
    use HasFactory;

    public $fillable = [
        'cbt_id',
        'student_id',
        'access_code_id',
        'status'
    ];

    // relationships
    // student
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
    // cbt
    public function cbt(): BelongsTo
    {
        return $this->belongsTo(Cbt::class);
    }

    // answer
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }
}
