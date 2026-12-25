<?php

namespace App\Http\Controllers\Student;

use App\Enums\AttemptStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveCbtSession;
use App\Models\AccessCode;
use App\Services\AssessmentEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccessCodeController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Home', [
            'adminLoginUrl' => '/admin/login',
        ]);
    }

    public function store(Request $request, AssessmentEligibilityService $eligibilityService): RedirectResponse
    {
        $validated = $request->validate([
            'access_code' => ['required', 'string', 'max:32'],
        ]);

        $accessCode = $eligibilityService->verifyAccessCode($validated['access_code']);

        $request->session()->regenerate();
        $request->session()->put(EnsureActiveCbtSession::SESSION_ACCESS_CODE_KEY, $accessCode->getKey());
        $request->session()->put(EnsureActiveCbtSession::SESSION_STUDENT_KEY, $accessCode->student_id);

        return redirect()->route('cbt.instructions');
    }

    public function instructions(Request $request): Response
    {
        /** @var AccessCode $accessCode */
        $accessCode = $request->attributes->get('cbt_access_code');
        $cbt = $accessCode->cbt;
        $student = $accessCode->student;
        $attempt = $accessCode->attempt;

        $canResume = $attempt !== null
            && $attempt->status === AttemptStatus::InProgress
            && ! $attempt->isExpired();

        return Inertia::render('Student/AssessmentInstructions', [
            'student' => [
                'fullname' => $student->fullname,
                'admission_number' => $student->admission_number,
                'class_name' => $student->currentEnrollment?->classArm?->full_name
                    ?? $cbt->classArm?->full_name
                    ?? $cbt->schoolClass?->name,
            ],
            'assessment' => [
                'id' => $cbt->id,
                'title' => $cbt->title,
                'type_name' => $cbt->assessmentType?->name,
                'category' => $cbt->assessmentType?->category?->label(),
                'subject' => $cbt->subject?->name,
                'class_name' => $cbt->classArm?->full_name ?? $cbt->schoolClass?->name,
                'duration' => $cbt->duration,
                'total_questions' => $cbt->total_questions,
                'total_marks' => (float) $cbt->total_marks,
                'instructions' => $cbt->instructions,
            ],
            'canResume' => $canResume,
            'remainingSeconds' => $canResume ? $attempt->remainingSeconds() : null,
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget([
            EnsureActiveCbtSession::SESSION_ACCESS_CODE_KEY,
            EnsureActiveCbtSession::SESSION_STUDENT_KEY,
        ]);

        return redirect()->route('home');
    }
}
