<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    /** @use HasFactory<\Database\Factories\ResultFactory> */
    use HasFactory;

    public $fillable = [
        'cbt_id',
        'student_id',
        'attempt_id',
        'score',
        'finalized_at',
    ];

    protected $casts = [
        'finalized_at'=>'datetime'
    ];

    // relationship
    public function student():BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
    // cbt
    public function cbt():BelongsTo
    {
        return $this->belongsTo(Cbt::class);
    }
    // attempt
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }
}
