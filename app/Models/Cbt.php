<?php

namespace App\Models;

use App\Enums\AssessmentCategory;
use App\Enums\AssessmentStatus;
use Database\Factories\CbtFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Cbt extends Model
{
    /** @use HasFactory<CbtFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => AssessmentStatus::Draft->value,
        'shuffle_questions' => false,
        'shuffle_options' => false,
        'max_attempts' => 1,
        'show_result_immediately' => false,
    ];

    /** @var list<string> */
    protected $fillable = [
        'assessment_type_id',
        'academic_session_id',
        'term_id',
        'subject_id',
        'school_class_id',
        'class_arm_id',
        'title',
        'instructions',
        'duration',
        'total_questions',
        'total_marks',
        'starts_at',
        'ends_at',
        'shuffle_questions',
        'shuffle_options',
        'max_attempts',
        'show_result_immediately',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration' => 'integer',
            'total_questions' => 'integer',
            'total_marks' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'max_attempts' => 'integer',
            'show_result_immediately' => 'boolean',
            'status' => AssessmentStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Cbt $cbt): void {
            if ($cbt->academic_session_id !== null && $cbt->term_id !== null) {
                $termMatchesSession = Term::query()
                    ->whereKey($cbt->term_id)
                    ->where('academic_session_id', $cbt->academic_session_id)
                    ->exists();

                if (! $termMatchesSession) {
                    throw ValidationException::withMessages([
                        'term_id' => 'The selected term does not belong to the selected academic session.',
                    ]);
                }
            }

            if ($cbt->school_class_id !== null && $cbt->class_arm_id !== null) {
                $armMatchesClass = ClassArm::query()
                    ->whereKey($cbt->class_arm_id)
                    ->where('school_class_id', $cbt->school_class_id)
                    ->exists();

                if (! $armMatchesClass) {
                    throw ValidationException::withMessages([
                        'class_arm_id' => 'The selected class arm does not belong to the selected class.',
                    ]);
                }
            }

            if ($cbt->school_class_id !== null && $cbt->subject_id !== null) {
                $subjectAssignedToClass = Subject::query()
                    ->whereKey($cbt->subject_id)
                    ->whereHas('schoolClasses', function (Builder $query) use ($cbt): void {
                        $query->whereKey($cbt->school_class_id);
                    })
                    ->exists();

                if (! $subjectAssignedToClass) {
                    throw ValidationException::withMessages([
                        'subject_id' => 'The selected subject is not assigned to the selected class.',
                    ]);
                }
            }

            if ($cbt->starts_at !== null && $cbt->ends_at !== null && ! $cbt->ends_at->isAfter($cbt->starts_at)) {
                throw ValidationException::withMessages([
                    'ends_at' => 'The end time must be after the start time.',
                ]);
            }

            if ($cbt->exists && $cbt->isDirty('status')) {
                $rawOriginal = $cbt->getRawOriginal('status');
                $originalStatus = $rawOriginal instanceof AssessmentStatus
                    ? $rawOriginal
                    : AssessmentStatus::tryFrom((string) $rawOriginal);
                $newStatus = $cbt->status instanceof AssessmentStatus
                    ? $cbt->status
                    : AssessmentStatus::tryFrom((string) $cbt->status);

                if ($originalStatus !== null && $newStatus !== null && ! $originalStatus->canTransitionTo($newStatus)) {
                    throw ValidationException::withMessages([
                        'status' => "Assessment status cannot transition from {$originalStatus->label()} to {$newStatus->label()}.",
                    ]);
                }
            }
        });
    }

    public function transitionTo(AssessmentStatus $status): void
    {
        $this->update(['status' => $status]);
    }

    public function isTest(): bool
    {
        return $this->assessmentType?->category === AssessmentCategory::Test;
    }

    public function isExamination(): bool
    {
        return $this->assessmentType?->category === AssessmentCategory::Examination;
    }

    /**
     * @param  Builder<Cbt>  $query
     * @return Builder<Cbt>
     */
    public function scopeOfCategory(Builder $query, AssessmentCategory $category): Builder
    {
        return $query->whereHas('assessmentType', function (Builder $typeQuery) use ($category): void {
            $typeQuery->where('category', $category->value);
        });
    }

    /**
     * @param  Builder<Cbt>  $query
     * @return Builder<Cbt>
     */
    public function scopeTests(Builder $query): Builder
    {
        return $query->ofCategory(AssessmentCategory::Test);
    }

    /**
     * @param  Builder<Cbt>  $query
     * @return Builder<Cbt>
     */
    public function scopeExaminations(Builder $query): Builder
    {
        return $query->ofCategory(AssessmentCategory::Examination);
    }

    /**
     * @return BelongsTo<AssessmentType, $this>
     */
    public function assessmentType(): BelongsTo
    {
        return $this->belongsTo(AssessmentType::class);
    }

    /**
     * @return BelongsTo<AcademicSession, $this>
     */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return BelongsTo<ClassArm, $this>
     */
    public function classArm(): BelongsTo
    {
        return $this->belongsTo(ClassArm::class);
    }

    public function canModifyQuestions(): bool
    {
        return $this->status->isEditable() && ! $this->attempts()->exists();
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<AccessCode, $this>
     */
    public function accessCode(): HasMany
    {
        return $this->hasMany(AccessCode::class);
    }

    /**
     * @return HasMany<Attempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    /**
     * @return HasMany<Result, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }
}
