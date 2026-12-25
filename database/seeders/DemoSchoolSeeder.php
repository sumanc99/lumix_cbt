<?php

namespace Database\Seeders;

use App\Actions\Assessment\GenerateAccessCodesAction;
use App\Actions\Assessment\PublishAssessmentAction;
use App\Actions\Assessment\SaveQuestionAction;
use App\Enums\AssessmentStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Models\AcademicSession;
use App\Models\AssessmentType;
use App\Models\Cbt;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\Term;
use Illuminate\Database\Seeder;

class DemoSchoolSeeder extends Seeder
{
    /**
     * Seed a complete demo school with enrolled students, active CBT assessments, questions, and access codes.
     */
    public function run(): void
    {
        $this->call([
            AcademicStructureSeeder::class,
            SubjectSeeder::class,
            AssessmentTypeSeeder::class,
        ]);

        $session = AcademicSession::current();
        $term = Term::current();

        $jss1 = SchoolClass::query()->where('name', 'JSS 1')->firstOrFail();
        $jss1A = ClassArm::query()->where('school_class_id', $jss1->id)->where('name', 'A')->firstOrFail();
        $jss1B = ClassArm::query()->where('school_class_id', $jss1->id)->where('name', 'B')->firstOrFail();

        $sss1 = SchoolClass::query()->where('name', 'SSS 1')->firstOrFail();
        $sss1A = ClassArm::query()->where('school_class_id', $sss1->id)->where('name', 'A')->firstOrFail();
        $sss1B = ClassArm::query()->where('school_class_id', $sss1->id)->where('name', 'B')->firstOrFail();

        $science = SubjectCategory::query()->where('slug', 'science')->firstOrFail();
        $arts = SubjectCategory::query()->where('slug', 'arts')->firstOrFail();
        $commercial = SubjectCategory::query()->where('slug', 'commercial')->firstOrFail();

        $students = [
            ['admission_number' => 'STU-2026-0001', 'fullname' => 'Amina Bello', 'class' => $jss1, 'arm' => $jss1A, 'category' => null],
            ['admission_number' => 'STU-2026-0002', 'fullname' => 'Chinedu Okafor', 'class' => $jss1, 'arm' => $jss1A, 'category' => null],
            ['admission_number' => 'STU-2026-0003', 'fullname' => 'Tunde Bakare', 'class' => $jss1, 'arm' => $jss1A, 'category' => null],
            ['admission_number' => 'STU-2026-0004', 'fullname' => 'Fatima Yusuf', 'class' => $jss1, 'arm' => $jss1B, 'category' => null],
            ['admission_number' => 'STU-2026-0005', 'fullname' => 'David Adewale', 'class' => $jss1, 'arm' => $jss1B, 'category' => null],
            ['admission_number' => 'STU-2026-0006', 'fullname' => 'Ngozi Eze', 'class' => $sss1, 'arm' => $sss1A, 'category' => $science],
            ['admission_number' => 'STU-2026-0007', 'fullname' => 'Ibrahim Musa', 'class' => $sss1, 'arm' => $sss1A, 'category' => $science],
            ['admission_number' => 'STU-2026-0008', 'fullname' => 'Grace Mensah', 'class' => $sss1, 'arm' => $sss1B, 'category' => $arts],
            ['admission_number' => 'STU-2026-0009', 'fullname' => 'Samuel Ojo', 'class' => $sss1, 'arm' => $sss1B, 'category' => $arts],
            ['admission_number' => 'STU-2026-0010', 'fullname' => 'Zainab Lawal', 'class' => $sss1, 'arm' => $sss1A, 'category' => $commercial],
        ];

        foreach ($students as $studentData) {
            $student = Student::query()->firstOrCreate(
                ['admission_number' => $studentData['admission_number']],
                [
                    'fullname' => $studentData['fullname'],
                    'status' => StudentStatus::Active,
                ]
            );

            StudentEnrollment::query()->firstOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_session_id' => $session->id,
                ],
                [
                    'school_class_id' => $studentData['class']->id,
                    'class_arm_id' => $studentData['arm']->id,
                    'subject_category_id' => $studentData['category']?->id,
                    'status' => EnrollmentStatus::Active,
                ]
            );
        }

        $math = Subject::query()->where('code', 'MTH')->firstOrFail();
        $physics = Subject::query()->where('code', 'PHY')->firstOrFail();
        $economics = Subject::query()->where('code', 'ECO')->firstOrFail();

        $ca1Type = AssessmentType::query()->where('slug', 'ca-1')->firstOrFail();
        $classTestType = AssessmentType::query()->where('slug', 'class-test')->firstOrFail();
        $firstTermExamType = AssessmentType::query()->where('slug', 'first-term-examination')->firstOrFail();

        $saveQuestion = app(SaveQuestionAction::class);
        $publisher = app(PublishAssessmentAction::class);
        $codeGenerator = app(GenerateAccessCodesAction::class);

        // 1. Active Test: JSS 1 Mathematics CA 1 (Immediate Results ON)
        $mathTest = Cbt::query()->firstOrCreate(
            ['title' => 'JSS 1 Mathematics CA 1'],
            [
                'assessment_type_id' => $ca1Type->id,
                'academic_session_id' => $session->id,
                'term_id' => $term->id,
                'school_class_id' => $jss1->id,
                'class_arm_id' => null,
                'subject_id' => $math->id,
                'instructions' => "Answer all 5 questions.\nEach question carries 2 marks.\nYour answers are saved automatically as you select them.",
                'duration' => 15,
                'total_questions' => 5,
                'total_marks' => 10.00,
                'shuffle_questions' => false,
                'shuffle_options' => true,
                'max_attempts' => 1,
                'show_result_immediately' => true,
                'status' => AssessmentStatus::Draft,
            ]
        );

        if ($mathTest->questions()->count() === 0 && $mathTest->canModifyQuestions()) {
            $mathQuestions = [
                [
                    'question' => 'What is the value of 12 × 8?',
                    'mark' => 2,
                    'options' => [
                        ['option_text' => '86', 'is_correct' => false],
                        ['option_text' => '96', 'is_correct' => true],
                        ['option_text' => '108', 'is_correct' => false],
                        ['option_text' => '92', 'is_correct' => false],
                    ],
                ],
                [
                    'question' => 'Simplify: 3x + 5x - 2x',
                    'mark' => 2,
                    'options' => [
                        ['option_text' => '6x', 'is_correct' => true],
                        ['option_text' => '8x', 'is_correct' => false],
                        ['option_text' => '10x', 'is_correct' => false],
                        ['option_text' => '4x', 'is_correct' => false],
                    ],
                ],
                [
                    'question' => 'What is the perimeter of a square with side length 7 cm?',
                    'mark' => 2,
                    'options' => [
                        ['option_text' => '14 cm', 'is_correct' => false],
                        ['option_text' => '21 cm', 'is_correct' => false],
                        ['option_text' => '28 cm', 'is_correct' => true],
                        ['option_text' => '49 cm', 'is_correct' => false],
                    ],
                ],
                [
                    'question' => 'Convert 3/4 to a percentage.',
                    'mark' => 2,
                    'options' => [
                        ['option_text' => '25%', 'is_correct' => false],
                        ['option_text' => '50%', 'is_correct' => false],
                        ['option_text' => '75%', 'is_correct' => true],
                        ['option_text' => '80%', 'is_correct' => false],
                    ],
                ],
                [
                    'question' => 'Which of the following is a prime number?',
                    'mark' => 2,
                    'options' => [
                        ['option_text' => '9', 'is_correct' => false],
                        ['option_text' => '15', 'is_correct' => false],
                        ['option_text' => '21', 'is_correct' => false],
                        ['option_text' => '19', 'is_correct' => true],
                    ],
                ],
            ];

            foreach ($mathQuestions as $item) {
                $saveQuestion->execute(
                    $mathTest,
                    ['question' => $item['question'], 'mark' => $item['mark']],
                    $item['options']
                );
            }
        }

        if ($mathTest->status === AssessmentStatus::Draft) {
            $publisher->activate($mathTest);
        }

        $codeGenerator->execute($mathTest->fresh());

        // 2. Active Examination: SSS 1 Physics First Term Examination (Science only, decimal marks 2.5 each)
        $physicsExam = Cbt::query()->firstOrCreate(
            ['title' => 'SSS 1 Physics First Term Examination'],
            [
                'assessment_type_id' => $firstTermExamType->id,
                'academic_session_id' => $session->id,
                'term_id' => $term->id,
                'school_class_id' => $sss1->id,
                'class_arm_id' => null,
                'subject_id' => $physics->id,
                'instructions' => "Formal First Term Examination.\nAnswer all 4 questions within 20 minutes.\nEach question carries 2.5 marks. Results will be released by your administrator.",
                'duration' => 20,
                'total_questions' => 4,
                'total_marks' => 10.00,
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'max_attempts' => 1,
                'show_result_immediately' => false,
                'status' => AssessmentStatus::Draft,
            ]
        );

        if ($physicsExam->questions()->count() === 0 && $physicsExam->canModifyQuestions()) {
            $physicsQuestions = [
                [
                    'question' => 'What is the SI unit of Force?',
                    'mark' => 2.5,
                    'options' => [
                        ['option_text' => 'Joule', 'is_correct' => false],
                        ['option_text' => 'Newton', 'is_correct' => true],
                        ['option_text' => 'Watt', 'is_correct' => false],
                        ['option_text' => 'Pascal', 'is_correct' => false],
                    ],
                ],
                [
                    'question' => 'Which of the following is a vector quantity?',
                    'mark' => 2.5,
                    'options' => [
                        ['option_text' => 'Mass', 'is_correct' => false],
                        ['option_text' => 'Time', 'is_correct' => false],
                        ['option_text' => 'Velocity', 'is_correct' => true],
                        ['option_text' => 'Temperature', 'is_correct' => false],
                    ],
                ],
                [
                    'question' => 'An object moves 100 m in 5 seconds at constant speed. What is its speed?',
                    'mark' => 2.5,
                    'options' => [
                        ['option_text' => '20 m/s', 'is_correct' => true],
                        ['option_text' => '25 m/s', 'is_correct' => false],
                        ['option_text' => '50 m/s', 'is_correct' => false],
                        ['option_text' => '500 m/s', 'is_correct' => false],
                    ],
                ],
                [
                    'question' => 'Which instrument is used to measure electric current?',
                    'mark' => 2.5,
                    'options' => [
                        ['option_text' => 'Voltmeter', 'is_correct' => false],
                        ['option_text' => 'Barometer', 'is_correct' => false],
                        ['option_text' => 'Ammeter', 'is_correct' => true],
                        ['option_text' => 'Thermometer', 'is_correct' => false],
                    ],
                ],
            ];

            foreach ($physicsQuestions as $item) {
                $saveQuestion->execute(
                    $physicsExam,
                    ['question' => $item['question'], 'mark' => $item['mark']],
                    $item['options']
                );
            }
        }

        if ($physicsExam->status === AssessmentStatus::Draft) {
            $publisher->activate($physicsExam);
        }

        $codeGenerator->execute($physicsExam->fresh());

        // 3. Draft Test: SSS 1 Economics Class Test (Commercial + Arts) for testing admin workflow
        Cbt::query()->firstOrCreate(
            ['title' => 'SSS 1 Economics Class Test'],
            [
                'assessment_type_id' => $classTestType->id,
                'academic_session_id' => $session->id,
                'term_id' => $term->id,
                'school_class_id' => $sss1->id,
                'class_arm_id' => null,
                'subject_id' => $economics->id,
                'instructions' => 'Add questions in Filament, then publish and generate access codes for Commercial & Arts students.',
                'duration' => 15,
                'total_questions' => 5,
                'total_marks' => 10.00,
                'show_result_immediately' => true,
                'status' => AssessmentStatus::Draft,
            ]
        );
    }
}
