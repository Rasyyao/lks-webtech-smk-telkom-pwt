<?php

namespace App\Http\Middleware;

use App\Services\Students\StudentSessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentCode
{
    public function __construct(
        private readonly StudentSessionService $studentSession,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $student = $this->studentSession->current($request);

        if ($student === null) {
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route('student.access');
        }

        $request->attributes->set('student', $student);

        return $next($request);
    }
}
