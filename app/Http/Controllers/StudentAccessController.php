<?php

namespace App\Http\Controllers;

use App\Services\Students\StudentSessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentAccessController extends Controller
{
    public function __construct(
        private readonly StudentSessionService $studentSession,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        if ($this->studentSession->current($request) !== null) {
            return redirect()->route('student.dashboard');
        }

        return view('student.access');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'access_code' => ['required', 'string', 'max:32'],
        ]);

        $this->studentSession->attempt($validated['access_code'], $request);

        return redirect()->intended(route('student.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->studentSession->forget($request);

        return redirect()->route('home');
    }
}
