<?php

use App\Models\AccessCode;
use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Result;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// test('example', function () {
//     $response = $this->get('/');

//     $response->assertStatus(200);
// });

it('allow student to have one result', function(){

    $student = Student::factory()->create();

    $result = Result::factory()
                ->for($student)
                ->create();

    expect($student->results)
    ->toHaveCount(1)
    // ->toContain($result);
    ->and($student->results->first()->id)->toBe($result->id);
});

it('allow student to have more than one result', function(){

    $student = Student::factory()->create();

    $results = Result::factory()
                ->count(10)
                ->for($student)
                ->create();
    expect($student->results)
            ->toHaveCount(10)
            ->and($student->results->pluck('id')->all())
            ->toEqual($results->pluck('id')->all())
    ;
});

it('allow student to have many attempts', function(){

    $student = Student::factory()->create();

    $attempts = Attempt::factory()
                    ->count(5)
                    ->for($student)
                    ->create();
    
    expect($student->attempts)
            ->toHaveCount(5);
});

it('allow student to have many access code', function(){

    $student = Student::factory()->create();

    $accessCodes = AccessCode::factory()
                        ->count(5)
                        ->for($student)
                        ->create();

    expect($student->accessCode)
            ->toHaveCount(5);
});

// it('allow student to have many answers', function(){

//      $student = Student::factory()->create();

//      $answers = Answer::factory()
//                     ->count(3)
//                     ->for($student)
//                     ->create();
    
//     expect($student->answers)
//             ->toHaveCount(3);
// });