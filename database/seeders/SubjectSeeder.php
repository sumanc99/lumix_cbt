<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\SubjectCategory;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    /**
     * Seed sample subject categories, deduplicated subjects, and class assignments.
     */
    public function run(): void
    {
        $science = SubjectCategory::query()->firstOrCreate(
            ['slug' => 'science'],
            ['name' => 'Science', 'description' => 'Science track subjects']
        );

        $arts = SubjectCategory::query()->firstOrCreate(
            ['slug' => 'arts'],
            ['name' => 'Arts', 'description' => 'Arts and humanities subjects']
        );

        $commercial = SubjectCategory::query()->firstOrCreate(
            ['slug' => 'commercial'],
            ['name' => 'Commercial', 'description' => 'Commercial and business subjects']
        );

        $allClassIds = SchoolClass::query()->pluck('id')->all();
        $sssClassIds = SchoolClass::query()
            ->whereHas('schoolSection', fn ($query) => $query->where('code', 'SSS'))
            ->pluck('id')
            ->all();

        $subjects = [
            ['name' => 'Mathematics', 'code' => 'MTH', 'is_general' => true, 'categories' => [], 'classes' => $allClassIds],
            ['name' => 'English Language', 'code' => 'ENG', 'is_general' => true, 'categories' => [], 'classes' => $allClassIds],
            ['name' => 'Civic Education', 'code' => 'CIV', 'is_general' => true, 'categories' => [], 'classes' => $allClassIds],
            ['name' => 'Physics', 'code' => 'PHY', 'is_general' => false, 'categories' => [$science->id], 'classes' => $sssClassIds],
            ['name' => 'Chemistry', 'code' => 'CHM', 'is_general' => false, 'categories' => [$science->id], 'classes' => $sssClassIds],
            ['name' => 'Biology', 'code' => 'BIO', 'is_general' => false, 'categories' => [$science->id], 'classes' => $sssClassIds],
            ['name' => 'Literature in English', 'code' => 'LIT', 'is_general' => false, 'categories' => [$arts->id], 'classes' => $sssClassIds],
            ['name' => 'Government', 'code' => 'GOV', 'is_general' => false, 'categories' => [$arts->id, $commercial->id], 'classes' => $sssClassIds],
            ['name' => 'History', 'code' => 'HIS', 'is_general' => false, 'categories' => [$arts->id], 'classes' => $sssClassIds],
            ['name' => 'Accounting', 'code' => 'ACC', 'is_general' => false, 'categories' => [$commercial->id], 'classes' => $sssClassIds],
            ['name' => 'Commerce', 'code' => 'COM', 'is_general' => false, 'categories' => [$commercial->id], 'classes' => $sssClassIds],
            ['name' => 'Economics', 'code' => 'ECO', 'is_general' => false, 'categories' => [$commercial->id, $arts->id], 'classes' => $sssClassIds],
        ];

        foreach ($subjects as $definition) {
            $subject = Subject::query()->firstOrCreate(
                ['name' => $definition['name']],
                [
                    'code' => $definition['code'],
                    'is_general' => $definition['is_general'],
                    'is_active' => true,
                ]
            );

            if (! $definition['is_general'] && $definition['categories'] !== []) {
                $subject->categories()->syncWithoutDetaching($definition['categories']);
            }

            if ($definition['classes'] !== []) {
                $subject->schoolClasses()->syncWithoutDetaching(
                    collect($definition['classes'])
                        ->mapWithKeys(fn (int $classId): array => [$classId => ['is_compulsory' => $definition['is_general']]])
                        ->all()
                );
            }
        }
    }
}
