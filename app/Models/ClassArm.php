<?php

namespace App\Models;

use Database\Factories\ClassArmFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassArm extends Model
{
    /** @use HasFactory<ClassArmFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'school_class_id',
        'name',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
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

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(function (): string {
            $className = $this->schoolClass?->name;
            $armName = trim($this->name);

            if ($className === null) {
                return $armName;
            }

            return strlen($armName) === 1
                ? "{$className}{$armName}"
                : "{$className} {$armName}";
        });
    }
}
