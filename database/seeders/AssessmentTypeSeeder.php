<?php

namespace Database\Seeders;

use App\Enums\AssessmentCategory;
use App\Models\AssessmentType;
use Illuminate\Database\Seeder;

class AssessmentTypeSeeder extends Seeder
{
    /**
     * Seed standard school assessment types across Tests and Examinations.
     */
    public function run(): void
    {
        $types = [
            ['name' => 'First Continuous Assessment (CA 1)', 'slug' => 'ca-1', 'category' => AssessmentCategory::Test, 'default_max_score' => 10.00],
            ['name' => 'Second Continuous Assessment (CA 2)', 'slug' => 'ca-2', 'category' => AssessmentCategory::Test, 'default_max_score' => 10.00],
            ['name' => 'Third Continuous Assessment (CA 3)', 'slug' => 'ca-3', 'category' => AssessmentCategory::Test, 'default_max_score' => 10.00],
            ['name' => 'Topic Test', 'slug' => 'topic-test', 'category' => AssessmentCategory::Test, 'default_max_score' => 10.00],
            ['name' => 'Class Test', 'slug' => 'class-test', 'category' => AssessmentCategory::Test, 'default_max_score' => 20.00],
            ['name' => 'First Term Examination', 'slug' => 'first-term-examination', 'category' => AssessmentCategory::Examination, 'default_max_score' => 60.00],
            ['name' => 'Second Term Examination', 'slug' => 'second-term-examination', 'category' => AssessmentCategory::Examination, 'default_max_score' => 60.00],
            ['name' => 'Third Term Examination', 'slug' => 'third-term-examination', 'category' => AssessmentCategory::Examination, 'default_max_score' => 60.00],
        ];

        foreach ($types as $type) {
            AssessmentType::query()->firstOrCreate(
                ['slug' => $type['slug']],
                [
                    'name' => $type['name'],
                    'category' => $type['category'],
                    'default_max_score' => $type['default_max_score'],
                    'is_active' => true,
                ]
            );
        }
    }
}
