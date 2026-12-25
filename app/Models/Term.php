<?php

namespace App\Models;

use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Term extends Model
{
    /** @use HasFactory<TermFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'academic_session_id',
        'name',
        'order',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Term $term): void {
            if (! $term->is_active) {
                return;
            }

            static::query()
                ->whereKeyNot($term->getKey())
                ->where('is_active', true)
                ->update(['is_active' => false]);

            AcademicSession::query()
                ->whereKeyNot($term->academic_session_id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            AcademicSession::query()
                ->whereKey($term->academic_session_id)
                ->where('is_active', false)
                ->update(['is_active' => true]);
        });
    }

    /**
     * @param  Builder<Term>  $query
     * @return Builder<Term>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function current(): ?self
    {
        return static::query()->active()->first();
    }

    public function activate(): void
    {
        DB::transaction(function (): void {
            $this->update(['is_active' => true]);
        });
    }

    /**
     * @return BelongsTo<AcademicSession, $this>
     */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /**
     * @return HasMany<Cbt, $this>
     */
    public function cbts(): HasMany
    {
        return $this->hasMany(Cbt::class);
    }
}
