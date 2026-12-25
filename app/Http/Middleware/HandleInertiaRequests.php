<?php

namespace App\Http\Middleware;

use App\Models\AccessCode;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'cbtSession' => function () use ($request): ?array {
                $accessCodeId = $request->session()->get(EnsureActiveCbtSession::SESSION_ACCESS_CODE_KEY);

                if (! $accessCodeId) {
                    return null;
                }

                /** @var AccessCode|null $accessCode */
                $accessCode = $request->attributes->get('cbt_access_code')
                    ?? AccessCode::query()
                        ->with(['student.currentEnrollment.classArm.schoolClass'])
                        ->find($accessCodeId);

                if ($accessCode === null || $accessCode->student === null) {
                    return null;
                }

                return [
                    'student' => [
                        'fullname' => $accessCode->student->fullname,
                        'admission_number' => $accessCode->student->admission_number,
                        'class_arm' => $accessCode->student->currentEnrollment?->classArm?->full_name,
                    ],
                ];
            },
        ];
    }
}
