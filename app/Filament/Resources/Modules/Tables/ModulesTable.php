<?php

namespace App\Filament\Resources\Modules\Tables;

use App\Enums\ModuleStatus;
use App\Models\Module;
use App\Services\Modules\ModuleScheduleService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class ModulesTable
{
    public static function configure(Table $table): Table
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (ModuleStatus $state): string => match ($state) {
                        ModuleStatus::Draft => 'gray',
                        ModuleStatus::Published => 'success',
                        ModuleStatus::Archived => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('opens_at')
                    ->label('Opens (WIB)')
                    ->dateTime('d M Y H:i', $displayTimezone)
                    ->placeholder('Not scheduled')
                    ->sortable(),
                TextColumn::make('closes_at')
                    ->label('Closes (WIB)')
                    ->dateTime('d M Y H:i', $displayTimezone)
                    ->placeholder('Not scheduled')
                    ->sortable(),
                TextColumn::make('weights')
                    ->label('Weights (BE/FE)')
                    ->state(fn (Module $record): string => "{$record->backend_weight}/{$record->frontend_weight}"),
                TextColumn::make('version')
                    ->label('Ver.')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        ModuleStatus::Draft->value => 'Draft',
                        ModuleStatus::Published->value => 'Published',
                        ModuleStatus::Archived->value => 'Archived',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('publish')
                    ->label('Publish')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Module $record): bool => $record->status === ModuleStatus::Draft)
                    ->action(function (Module $record): void {
                        try {
                            app(ModuleScheduleService::class)->publish($record);

                            Notification::make()
                                ->title('Module published')
                                ->success()
                                ->send();
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Cannot publish module')
                                ->body(collect($e->errors())->flatten()->implode(' '))
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('archive')
                    ->label('Archive')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Module $record): bool => $record->status !== ModuleStatus::Archived)
                    ->action(function (Module $record): void {
                        app(ModuleScheduleService::class)->archive($record);

                        Notification::make()
                            ->title('Module archived')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
