<?php

use App\Http\Controllers\Student\AccessCodeController;
use App\Http\Controllers\Student\AnswerController;
use App\Http\Controllers\Student\AssessmentController;
use App\Http\Controllers\Student\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AccessCodeController::class, 'create'])->name('home');
Route::post('/access-code', [AccessCodeController::class, 'store'])
    ->middleware('throttle:cbt-access-code')
    ->name('cbt.access-code.store');

Route::middleware('cbt.session')->prefix('cbt')->name('cbt.')->group(function () {
    Route::get('/instructions', [AccessCodeController::class, 'instructions'])->name('instructions');
    Route::post('/start', [AssessmentController::class, 'start'])->name('start');
    Route::get('/attempts/{attempt}', [AssessmentController::class, 'take'])->name('attempt.take');
    Route::put('/attempts/{attempt}/answers', [AnswerController::class, 'upsert'])
        ->middleware('throttle:cbt-answer-save')
        ->name('attempt.answers.upsert');
    Route::post('/attempts/{attempt}/submit', [SubmissionController::class, 'store'])
        ->middleware('throttle:cbt-submit')
        ->name('attempt.submit');
    Route::get('/attempts/{attempt}/submitted', [SubmissionController::class, 'show'])->name('attempt.submitted');
    Route::post('/exit', [AccessCodeController::class, 'destroy'])->name('exit');
});
