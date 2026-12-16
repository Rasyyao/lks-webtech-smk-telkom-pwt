<?php

namespace App\Filament\Resources\Modules\Schemas;

use App\Enums\ModuleStatus;
use App\Models\Setting;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                        if ($operation === 'create' && filled($state)) {
                            $set('slug', Str::slug($state));
                        }
                    }),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->alphaDash()
                    ->unique(ignoreRecord: true),
                Textarea::make('description')
                    ->rows(3)
                    ->columnSpanFull(),
                Select::make('status')
                    ->options([
                        ModuleStatus::Draft->value => 'Draft',
                        ModuleStatus::Published->value => 'Published',
                        ModuleStatus::Archived->value => 'Archived',
                    ])
                    ->default(ModuleStatus::Draft->value)
                    ->required()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if ($value === ModuleStatus::Published->value && Setting::query()->first()?->final_deadline_at === null) {
                            $fail('Set the final deadline in Event Settings before publishing a module.');
                        }
                    }),
                DateTimePicker::make('opens_at')
                    ->label('Opens at (WIB)')
                    ->timezone($displayTimezone)
                    ->seconds(false)
                    ->requiredIf('status', ModuleStatus::Published->value),
                DateTimePicker::make('closes_at')
                    ->label('Closes at (WIB)')
                    ->timezone($displayTimezone)
                    ->seconds(false)
                    ->requiredIf('status', ModuleStatus::Published->value)
                    ->after('opens_at')
                    ->beforeOrEqual(fn (): ?string => Setting::query()->first()?->final_deadline_at?->copy()->timezone($displayTimezone)->toDateTimeString()),
                TextInput::make('backend_weight')
                    ->label('Backend weight (%)')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100)
                    ->default(50)
                    ->required(),
                TextInput::make('frontend_weight')
                    ->label('Frontend weight (%)')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100)
                    ->default(50)
                    ->required()
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $backend = (int) $get('backend_weight');
                        $frontend = (int) $value;

                        if (($backend + $frontend) !== 100) {
                            $fail('Backend weight and frontend weight must total 100.');
                        }
                    }),
            ]);
    }
}
