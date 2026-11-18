<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessCode extends Model
{
    /** @use HasFactory<\Database\Factories\AccessCodeFactory> */
    use HasFactory;

    public $fillable = [
        'cbt_id',
        'student_id',
        'code',
        'status'
    ];

    // retionships
    // cbt
    public function cbt(): BelongsTo
    {
        return $this->belongsTo(Cbt::class);
    }
    // student
    public function student():BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

}
