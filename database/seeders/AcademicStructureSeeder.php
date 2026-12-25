<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\ClassArm;
use App\Models\SchoolClass;
use App\Models\SchoolSection;
use App\Models\Term;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    /**
     * Seed a sample academic calendar, sections, classes, progression path, and class arms.
     */
    public function run(): void
    {
        $session = AcademicSession::query()->firstOrCreate(
            ['name' => '2026/2027'],
            [
                'starts_at' => '2026-09-01',
                'ends_at' => '2027-07-31',
                'is_active' => true,
            ]
        );

        $terms = [
            ['name' => 'First Term', 'order' => 1, 'is_active' => true],
            ['name' => 'Second Term', 'order' => 2, 'is_active' => false],
            ['name' => 'Third Term', 'order' => 3, 'is_active' => false],
        ];

        foreach ($terms as $termData) {
            Term::query()->firstOrCreate(
                [
                    'academic_session_id' => $session->id,
                    'name' => $termData['name'],
                ],
                [
                    'order' => $termData['order'],
                    'is_active' => $termData['is_active'],
                ]
            );
        }

        $jss = SchoolSection::query()->firstOrCreate(
            ['code' => 'JSS'],
            ['name' => 'Junior Secondary School', 'order' => 1]
        );

        $sss = SchoolSection::query()->firstOrCreate(
            ['code' => 'SSS'],
            ['name' => 'Senior Secondary School', 'order' => 2]
        );

        $classDefinitions = [
            ['section' => $jss, 'name' => 'JSS 1', 'level_order' => 1, 'is_terminal' => false, 'arms' => ['A', 'B', 'C']],
            ['section' => $jss, 'name' => 'JSS 2', 'level_order' => 2, 'is_terminal' => false, 'arms' => ['A', 'B']],
            ['section' => $jss, 'name' => 'JSS 3', 'level_order' => 3, 'is_terminal' => false, 'arms' => ['A', 'B']],
            ['section' => $sss, 'name' => 'SSS 1', 'level_order' => 4, 'is_terminal' => false, 'arms' => ['A', 'B']],
            ['section' => $sss, 'name' => 'SSS 2', 'level_order' => 5, 'is_terminal' => false, 'arms' => ['A', 'B']],
            ['section' => $sss, 'name' => 'SSS 3', 'level_order' => 6, 'is_terminal' => true, 'arms' => ['A', 'B']],
        ];

        /** @var array<int, SchoolClass> $createdClasses */
        $createdClasses = [];

        foreach ($classDefinitions as $definition) {
            $schoolClass = SchoolClass::query()->firstOrCreate(
                ['name' => $definition['name']],
                [
                    'school_section_id' => $definition['section']->id,
                    'level_order' => $definition['level_order'],
                    'is_terminal' => $definition['is_terminal'],
                ]
            );

            $createdClasses[] = $schoolClass;

            foreach ($definition['arms'] as $armName) {
                ClassArm::query()->firstOrCreate(
                    [
                        'school_class_id' => $schoolClass->id,
                        'name' => $armName,
                    ],
                    ['is_active' => true]
                );
            }
        }

        for ($i = 0; $i < count($createdClasses) - 1; $i++) {
            $currentClass = $createdClasses[$i];
            $nextClass = $createdClasses[$i + 1];

            if (! $currentClass->is_terminal && $currentClass->next_class_id !== $nextClass->id) {
                $currentClass->update(['next_class_id' => $nextClass->id]);
            }
        }
    }
}
