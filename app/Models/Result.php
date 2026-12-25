<?php

namespace App\Models;

use App\Enums\AssessmentCategory;
use Database\Factories\ResultFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    /** @use HasFactory<ResultFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'cbt_id',
        'student_id',
        'attempt_id',
        'class_arm_id',
        'score',
        'total_marks',
        'percentage',
        'total_questions',
        'correct_answers',
        'wrong_answers',
        'unanswered',
        'finalized_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'total_marks' => 'decimal:2',
            'percentage' => 'decimal:2',
            'total_questions' => 'integer',
            'correct_answers' => 'integer',
            'wrong_answers' => 'integer',
            'unanswered' => 'integer',
            'finalized_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Result>  $query
     * @return Builder<Result>
     */
    public function scopeForSession(Builder $query, AcademicSession|int $session): Builder
    {
        $sessionId = $session instanceof AcademicSession ? $session->getKey() : $session;

        return $query->whereHas('cbt', fn (Builder $cbtQuery): Builder => $cbtQuery->where('academic_session_id', $sessionId));
    }

    /**
     * @param  Builder<Result>  $query
     * @return Builder<Result>
     */
    public function scopeForTerm(Builder $query, Term|int $term): Builder
    {
        $termId = $term instanceof Term ? $term->getKey() : $term;

        return $query->whereHas('cbt', fn (Builder $cbtQuery): Builder => $cbtQuery->where('term_id', $termId));
    }

    /**
     * @param  Builder<Result>  $query
     * @return Builder<Result>
     */
    public function scopeForCategory(Builder $query, AssessmentCategory $category): Builder
    {
        return $query->whereHas('cbt.assessmentType', fn (Builder $typeQuery): Builder => $typeQuery->where('category', $category->value));
    }

    /**
     * @param  Builder<Result>  $query
     * @return Builder<Result>
     */
    public function scopeForAssessmentType(Builder $query, AssessmentType|int $assessmentType): Builder
    {
        $typeId = $assessmentType instanceof AssessmentType ? $assessmentType->getKey() : $assessmentType;

        return $query->whereHas('cbt', fn (Builder $cbtQuery): Builder => $cbtQuery->where('assessment_type_id', $typeId));
    }

    /**
     * @param  Builder<Result>  $query
     * @return Builder<Result>
     */
    public function scopeForSubject(Builder $query, Subject|int $subject): Builder
    {
        $subjectId = $subject instanceof Subject ? $subject->getKey() : $subject;

        return $query->whereHas('cbt', fn (Builder $cbtQuery): Builder => $cbtQuery->where('subject_id', $subjectId));
    }

    /**
     * @param  Builder<Result>  $query
     * @return Builder<Result>
     */
    public function scopeForClass(Builder $query, SchoolClass|int $schoolClass): Builder
    {
        $classId = $schoolClass instanceof SchoolClass ? $schoolClass->getKey() : $schoolClass;

        return $query->whereHas('cbt', fn (Builder $cbtQuery): Builder => $cbtQuery->where('school_class_id', $classId));
    }

    /**
     * @param  Builder<Result>  $query
     * @return Builder<Result>
     */
    public function scopeForClassArm(Builder $query, ClassArm|int $classArm): Builder
    {
        $armId = $classArm instanceof ClassArm ? $classArm->getKey() : $classArm;

        return $query->where('class_arm_id', $armId);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Cbt, $this>
     */
    public function cbt(): BelongsTo
    {
        return $this->belongsTo(Cbt::class);
    }

    /**
     * @return BelongsTo<Attempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    /**
     * @return BelongsTo<ClassArm, $this>
     */
    public function classArm(): BelongsTo
    {
        return $this->belongsTo(ClassArm::class);
    }
}
