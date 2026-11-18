<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cbt extends Model
{
    /** @use HasFactory<\Database\Factories\CbtFactory> */
    use HasFactory;

    public $fillable = [
            "title",
            "duration",
            "total_questions",
            "total_marks",
            "status",
    ];

    // relationships
    // hasmany(questions)
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
    // hasmany(accessCode)
    public function accessCode(): HasMany
    {
        return $this->hasMany(AccessCode::class);
    }
    // hasmany(attempts)
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }
    // hasmany(results)
    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }
}
