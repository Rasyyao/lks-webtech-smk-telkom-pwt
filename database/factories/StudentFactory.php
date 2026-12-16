<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'access_code_hash' => Student::hashAccessCode(Str::upper(Str::random(8))),
            'code_version' => 1,
            'is_active' => true,
        ];
    }
}
