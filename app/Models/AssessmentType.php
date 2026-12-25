<?php

namespace App\Models;

use App\Enums\AssessmentCategory;
use Database\Factories\AssessmentTypeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AssessmentType extends Model
{
    /** @use HasFactory<AssessmentTypeFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'slug',
        'category',
        'default_max_score',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => AssessmentCategory::class,
            'default_max_score' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AssessmentType $type): void {
            if (blank($type->slug) && filled($type->name)) {
                $type->slug = Str::slug($type->name);
            }
        });
    }

    /**
     * @param  Builder<AssessmentType>  $query
     * @return Builder<AssessmentType>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<AssessmentType>  $query
     * @return Builder<AssessmentType>
     */
    public function scopeOfCategory(Builder $query, AssessmentCategory $category): Builder
    {
        return $query->where('category', $category->value);
    }

    /**
     * @return HasMany<Cbt, $this>
     */
    public function cbts(): HasMany
    {
        return $this->hasMany(Cbt::class);
    }
}
