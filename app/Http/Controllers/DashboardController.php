<?php

namespace App\Http\Controllers;

use App\Models\Cbt;
use App\Models\Student;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the authenticated dashboard.
     */
    public function __invoke(): View
    {
        return view('dashboard', [
            'studentCount' => Student::query()->count(),
            'cbtCount' => Cbt::query()->count(),
        ]);
    }
}
