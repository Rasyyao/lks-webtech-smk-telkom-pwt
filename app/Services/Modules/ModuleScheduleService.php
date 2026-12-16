<?php

namespace App\Services\Modules;

use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Models\Module;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class ModuleScheduleService
{
    public function validateWeights(int $backendWeight, int $frontendWeight): void
    {
        if ($backendWeight < 0 || $backendWeight > 100 || $frontendWeight < 0 || $frontendWeight > 100) {
            throw ValidationException::withMessages([
                'backend_weight' => 'Weights must be between 0 and 100.',
            ]);
        }

        if (($backendWeight + $frontendWeight) !== 100) {
            throw ValidationException::withMessages([
                'frontend_weight' => 'Backend weight and frontend weight must total 100.',
            ]);
        }
    }

    public function validateSchedule(?CarbonInterface $opensAt, ?CarbonInterface $closesAt, bool $requireSchedule = false): void
    {
        if ($requireSchedule && ($opensAt === null || $closesAt === null)) {
            throw ValidationException::withMessages([
                'opens_at' => 'Opening and closing times are required before publishing a module.',
            ]);
        }

        if ($opensAt !== null && $closesAt !== null && $closesAt->lte($opensAt)) {
            throw ValidationException::withMessages([
                'closes_at' => 'Closing time must be after the opening time.',
            ]);
        }

        $finalDeadline = Setting::query()->first()?->final_deadline_at;

        if ($requireSchedule && $finalDeadline === null) {
            throw ValidationException::withMessages([
                'closes_at' => 'Set the final deadline in Event Settings before publishing a module.',
            ]);
        }

        if ($closesAt !== null && $finalDeadline !== null && $closesAt->gt($finalDeadline)) {
            throw ValidationException::withMessages([
                'closes_at' => 'Closing time cannot be after the final deadline.',
            ]);
        }
    }

    public function publish(Module $module): void
    {
        $this->validateWeights((int) $module->backend_weight, (int) $module->frontend_weight);
        $this->validateSchedule($module->opens_at, $module->closes_at, requireSchedule: true);

        if ($module->checked_version === null || $module->checked_version !== $module->version) {
            throw ValidationException::withMessages([
                'status' => 'Run the module check and score 100 on the current version before publishing.',
            ]);
        }

        $module->forceFill([
            'status' => ModuleStatus::Published,
        ])->save();
    }

    public function archive(Module $module): void
    {
        $module->forceFill([
            'status' => ModuleStatus::Archived,
        ])->save();
    }

    public function shouldBumpVersionForFileType(ModuleFileType $type): bool
    {
        return in_array($type, [
            ModuleFileType::Dump,
            ModuleFileType::Collection,
            ModuleFileType::PlaywrightSpec,
            ModuleFileType::ReferenceBackend,
            ModuleFileType::ReferenceFrontend,
        ], true);
    }

    public function bumpVersionIfNeeded(Module $module, ModuleFileType $type): void
    {
        if (! $this->shouldBumpVersionForFileType($type)) {
            return;
        }

        $module->increment('version');
    }
}
