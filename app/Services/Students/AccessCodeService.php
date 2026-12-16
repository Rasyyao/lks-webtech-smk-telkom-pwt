<?php

namespace App\Services\Students;

use App\Models\Student;

class AccessCodeService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const CODE_LENGTH = 8;

    public function generateCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;

        do {
            $code = '';

            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, $maxIndex)];
            }

            $hash = Student::hashAccessCode($code);
        } while (Student::query()->where('access_code_hash', $hash)->exists());

        return $code;
    }

    /**
     * @return array{student: Student, code: string}
     */
    public function createStudent(string $name, bool $isActive = true): array
    {
        $code = $this->generateCode();

        $student = Student::query()->create([
            'name' => $name,
            'access_code_hash' => Student::hashAccessCode($code),
            'code_version' => 1,
            'is_active' => $isActive,
        ]);

        return [
            'student' => $student,
            'code' => $code,
        ];
    }

    public function replaceCode(Student $student): string
    {
        $code = $this->generateCode();

        $student->forceFill([
            'access_code_hash' => Student::hashAccessCode($code),
            'code_version' => $student->code_version + 1,
        ])->save();

        return $code;
    }
}
