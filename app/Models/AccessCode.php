<?php

namespace App\Models;

use App\Enums\AccessCodeStatus;
use Database\Factories\AccessCodeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AccessCode extends Model
{
    /** @use HasFactory<AccessCodeFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => AccessCodeStatus::Active->value,
    ];

    /** @var list<string> */
    protected $fillable = [
        'cbt_id',
        'student_id',
        'code',
        'status',
        'used_at',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AccessCodeStatus::class,
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->status === AccessCodeStatus::Expired
            || ($this->expires_at !== null && now()->greaterThan($this->expires_at));
    }

    /**
     * @return BelongsTo<Cbt, $this>
     */
    public function cbt(): BelongsTo
    {
        return $this->belongsTo(Cbt::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return HasOne<Attempt, $this>
     */
    public function attempt(): HasOne
    {
        return $this->hasOne(Attempt::class)->latestOfMany();
    }
}
