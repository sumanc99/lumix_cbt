<?php

namespace App\Models;

use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'code',
        'is_general',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_general' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Subject $subject): void {
            if ($subject->is_general) {
                $subject->categories()->detach();
            }
        });
    }

    /**
     * @param  Builder<Subject>  $query
     * @return Builder<Subject>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('subjects.is_active', true);
    }

    /**
     * Filter active subjects assigned to a class level and matching general or category eligibility.
     *
     * @param  Builder<Subject>  $query
     * @return Builder<Subject>
     */
    public function scopeAvailableFor(
        Builder $query,
        SchoolClass|int $schoolClass,
        SubjectCategory|int|null $category = null
    ): Builder {
        $classId = $schoolClass instanceof SchoolClass ? $schoolClass->getKey() : $schoolClass;
        $categoryId = $category instanceof SubjectCategory ? $category->getKey() : $category;

        return $query
            ->active()
            ->whereHas('schoolClasses', function (Builder $classQuery) use ($classId): void {
                $classQuery->whereKey($classId);
            })
            ->where(function (Builder $eligibilityQuery) use ($categoryId): void {
                $eligibilityQuery->where('subjects.is_general', true);

                if ($categoryId === null) {
                    $eligibilityQuery->orWhereDoesntHave('categories');

                    return;
                }

                $eligibilityQuery->orWhereHas('categories', function (Builder $categoryQuery) use ($categoryId): void {
                    $categoryQuery->whereKey($categoryId);
                });
            });
    }

    /**
     * @return BelongsToMany<SubjectCategory, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(SubjectCategory::class, 'subject_category_subject')
            ->withTimestamps()
            ->orderBy('subject_categories.name');
    }

    /**
     * @return BelongsToMany<SchoolClass, $this>
     */
    public function schoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'class_subject')
            ->withPivot('is_compulsory')
            ->withTimestamps()
            ->orderBy('school_classes.level_order');
    }

    /**
     * @return HasMany<Cbt, $this>
     */
    public function cbts(): HasMany
    {
        return $this->hasMany(Cbt::class);
    }
}
