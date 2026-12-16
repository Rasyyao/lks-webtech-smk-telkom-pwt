<?php

namespace Database\Factories;

use App\Enums\ModuleFileType;
use App\Models\Module;
use App\Models\ModuleFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModuleFile>
 */
class ModuleFileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'type' => ModuleFileType::Soal,
            'path' => 'modules/1/soal.pdf',
            'original_name' => 'soal.pdf',
        ];
    }
}
