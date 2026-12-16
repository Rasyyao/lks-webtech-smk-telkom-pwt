<?php

namespace App\Services\Students;

use App\Models\Student;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class StudentSessionService
{
    public const COOKIE_NAME = 'lks_student_access';

    public const SESSION_STUDENT_ID = 'lks_student_id';

    public const SESSION_CODE_VERSION = 'lks_student_code_version';

    public const REMEMBER_MINUTES = 43200; // 30 days

    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function attempt(string $code, Request $request): Student
    {
        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'access_code' => "Too many wrong attempts. Please wait {$seconds} seconds and try again.",
            ]);
        }

        $normalized = strtoupper(trim($code));
        $student = $normalized !== ''
            ? Student::query()
                ->where('access_code_hash', Student::hashAccessCode($normalized))
                ->where('is_active', true)
                ->first()
            : null;

        if ($student === null) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'access_code' => 'Invalid or inactive access code.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $this->remember($student, $request);

        return $student;
    }

    public function remember(Student $student, Request $request): void
    {
        $request->session()->put([
            self::SESSION_STUDENT_ID => $student->id,
            self::SESSION_CODE_VERSION => $student->code_version,
        ]);

        $payload = json_encode([
            'id' => $student->id,
            'version' => $student->code_version,
        ], JSON_THROW_ON_ERROR);

        Cookie::queue(Cookie::make(
            name: self::COOKIE_NAME,
            value: $payload,
            minutes: self::REMEMBER_MINUTES,
            path: '/',
            domain: config('session.domain'),
            secure: (bool) config('session.secure', false),
            httpOnly: true,
            raw: false,
            sameSite: config('session.same_site', 'lax'),
        ));
    }

    public function current(Request $request): ?Student
    {
        $studentId = $request->session()->get(self::SESSION_STUDENT_ID);
        $codeVersion = $request->session()->get(self::SESSION_CODE_VERSION);

        if ($studentId === null || $codeVersion === null) {
            $rawCookie = $request->cookie(self::COOKIE_NAME);

            if (! is_string($rawCookie) || $rawCookie === '') {
                return null;
            }

            $decoded = json_decode($rawCookie, true);

            if (! is_array($decoded) || ! isset($decoded['id'], $decoded['version'])) {
                $this->forget($request);

                return null;
            }

            $studentId = (int) $decoded['id'];
            $codeVersion = (int) $decoded['version'];
        }

        $student = Student::query()->find((int) $studentId);

        if (
            $student === null
            || ! $student->is_active
            || $student->code_version !== (int) $codeVersion
        ) {
            $this->forget($request);

            return null;
        }

        if ($request->session()->get(self::SESSION_STUDENT_ID) !== $student->id) {
            $request->session()->put([
                self::SESSION_STUDENT_ID => $student->id,
                self::SESSION_CODE_VERSION => $student->code_version,
            ]);
        }

        return $student;
    }

    public function forget(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_STUDENT_ID,
            self::SESSION_CODE_VERSION,
        ]);

        Cookie::queue(Cookie::forget(
            self::COOKIE_NAME,
            '/',
            config('session.domain'),
        ));
    }

    public function canViewSubmission(Request $request, Submission $submission): bool
    {
        if ($request->user() !== null) {
            return true;
        }

        $student = $this->current($request);

        if ($student === null || $submission->is_module_check) {
            return false;
        }

        return $submission->student_id === $student->id;
    }

    private function throttleKey(Request $request): string
    {
        return 'student-access:'.($request->ip() ?? 'unknown');
    }
}
