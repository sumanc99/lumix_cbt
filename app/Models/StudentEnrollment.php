<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Database\Factories\StudentEnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class StudentEnrollment extends Model
{
    /** @use HasFactory<StudentEnrollmentFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'student_id',
        'academic_session_id',
        'school_class_id',
        'class_arm_id',
        'subject_category_id',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (StudentEnrollment $enrollment): void {
            $armMatchesClass = ClassArm::query()
                ->whereKey($enrollment->class_arm_id)
                ->where('school_class_id', $enrollment->school_class_id)
                ->exists();

            if (! $armMatchesClass) {
                throw ValidationException::withMessages([
                    'class_arm_id' => 'The selected class arm does not belong to the selected class.',
                ]);
            }
        });
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<AcademicSession, $this>
     */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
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

    /**
     * @return BelongsTo<SubjectCategory, $this>
     */
    public function subjectCategory(): BelongsTo
    {
        return $this->belongsTo(SubjectCategory::class);
    }
}
