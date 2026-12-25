<?php

namespace App\Models;

use Database\Factories\AcademicSessionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class AcademicSession extends Model
{
    /** @use HasFactory<AcademicSessionFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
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
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (AcademicSession $session): void {
            if (! $session->is_active) {
                return;
            }

            static::query()
                ->whereKeyNot($session->getKey())
                ->where('is_active', true)
                ->update(['is_active' => false]);

            Term::query()
                ->where('academic_session_id', '!=', $session->getKey())
                ->where('is_active', true)
                ->update(['is_active' => false]);
        });
    }

    /**
     * @param  Builder<AcademicSession>  $query
     * @return Builder<AcademicSession>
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
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class)->orderBy('order')->orderBy('id');
    }

    /**
     * @return HasOne<Term, $this>
     */
    public function activeTerm(): HasOne
    {
        return $this->hasOne(Term::class)->where('is_active', true);
    }

    /**
     * @return HasMany<StudentEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    /**
     * @return HasMany<Cbt, $this>
     */
    public function cbts(): HasMany
    {
        return $this->hasMany(Cbt::class);
    }
}
