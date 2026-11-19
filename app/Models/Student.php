<?php

namespace App\Models;
use App\Models\Result;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;
    
    public $fillable = ["fullname"];

    // relationships

    // results 
    public function results():HasMany
    {
        return $this->hasMany(Result::class);
    }

    // attempts
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    // access code 
    public function accessCode(): HasMany
    {
        return $this->hasMany(AccessCode::class);
    }

    // answers
    // public function answers(): HasMany
    // {
    //     return $this->hasMany(Answer::class);
    // }
}
