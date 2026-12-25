<?php

namespace App\Models;

use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'school_section_id',
        'name',
        'level_order',
        'next_class_id',
        'is_terminal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level_order' => 'integer',
            'is_terminal' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SchoolClass $schoolClass): void {
            if ($schoolClass->is_terminal && $schoolClass->next_class_id !== null) {
                throw ValidationException::withMessages([
                    'next_class_id' => 'A terminal class cannot have a next class in the progression path.',
                ]);
            }

            if ($schoolClass->next_class_id === null) {
                return;
            }

            if ($schoolClass->exists && (int) $schoolClass->next_class_id === (int) $schoolClass->getKey()) {
                throw ValidationException::withMessages([
                    'next_class_id' => 'A class cannot progress to itself.',
                ]);
            }

            if ($schoolClass->exists && $schoolClass->wouldCreateProgressionCycle((int) $schoolClass->next_class_id)) {
                throw ValidationException::withMessages([
                    'next_class_id' => 'This selection creates a circular class progression path.',
                ]);
            }
        });
    }

    public function wouldCreateProgressionCycle(int $candidateNextClassId): bool
    {
        $selfId = (int) $this->getKey();
        $visited = [$selfId => true];
        $currentId = $candidateNextClassId;

        while ($currentId !== null) {
            if (isset($visited[$currentId])) {
                return true;
            }

            $visited[$currentId] = true;
            $currentId = static::query()->whereKey($currentId)->value('next_class_id');
            $currentId = $currentId !== null ? (int) $currentId : null;
        }

        return false;
    }

    /**
     * Resolve the ordered progression path starting from this class.
     *
     * @return list<string>
     */
    public function progressionPath(): array
    {
        $path = [$this->name];
        $visited = [$this->getKey() => true];
        $current = $this->nextClass;

        while ($current !== null && ! isset($visited[$current->getKey()])) {
            $path[] = $current->name;
            $visited[$current->getKey()] = true;
            $current = $current->nextClass;
        }

        return $path;
    }

    /**
     * @return BelongsTo<SchoolSection, $this>
     */
    public function schoolSection(): BelongsTo
    {
        return $this->belongsTo(SchoolSection::class);
    }

    /**
     * @return HasMany<ClassArm, $this>
     */
    public function classArms(): HasMany
    {
        return $this->hasMany(ClassArm::class)->orderBy('name');
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function nextClass(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_class_id');
    }

    /**
     * @return HasMany<SchoolClass, $this>
     */
    public function previousClasses(): HasMany
    {
        return $this->hasMany(self::class, 'next_class_id');
    }

    /**
     * @return BelongsToMany<Subject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'class_subject')
            ->withPivot('is_compulsory')
            ->withTimestamps()
            ->orderBy('subjects.name');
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
