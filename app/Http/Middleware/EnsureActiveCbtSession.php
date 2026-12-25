<?php

namespace App\Http\Middleware;

use App\Enums\AccessCodeStatus;
use App\Models\AccessCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveCbtSession
{
    public const SESSION_ACCESS_CODE_KEY = 'cbt_access_code_id';

    public const SESSION_STUDENT_KEY = 'cbt_student_id';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $accessCodeId = $request->session()->get(self::SESSION_ACCESS_CODE_KEY);
        $studentId = $request->session()->get(self::SESSION_STUDENT_KEY);

        if (! $accessCodeId || ! $studentId) {
            return redirect()->route('home')->withErrors([
                'access_code' => 'Please enter your access code to continue.',
            ]);
        }

        $accessCode = AccessCode::query()
            ->with([
                'student.currentEnrollment.classArm.schoolClass',
                'cbt.assessmentType',
                'cbt.subject',
                'cbt.schoolClass',
                'cbt.classArm',
                'attempt',
            ])
            ->whereKey($accessCodeId)
            ->where('student_id', $studentId)
            ->first();

        if ($accessCode === null || $accessCode->status === AccessCodeStatus::Revoked) {
            $request->session()->forget([self::SESSION_ACCESS_CODE_KEY, self::SESSION_STUDENT_KEY]);

            return redirect()->route('home')->withErrors([
                'access_code' => 'Your assessment session is no longer valid. Please enter your access code again.',
            ]);
        }

        $request->attributes->set('cbt_access_code', $accessCode);

        return $next($request);
    }
}
