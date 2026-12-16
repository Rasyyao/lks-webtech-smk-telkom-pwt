<?php

namespace App\Filament\Resources\Students\Tables;

use App\Models\Student;
use App\Services\Students\AccessCodeService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('code_version')
                    ->label('Code Version')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d M Y H:i', config('app.display_timezone'))
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Active Status'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('replaceAccessCode')
                    ->label('Replace code')
                    ->icon(Heroicon::OutlinedKey)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Replace access code')
                    ->modalDescription('The old access code and any remembered sessions for this student will stop working immediately.')
                    ->action(function (Student $record): void {
                        $newCode = app(AccessCodeService::class)->replaceCode($record);

                        Notification::make()
                            ->title('Access code replaced')
                            ->body("New access code for {$record->name}: {$newCode} — copy it now; it will not be shown again.")
                            ->success()
                            ->persistent()
                            ->send();
                    }),
                Action::make('toggleActive')
                    ->label(fn (Student $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                    ->color(fn (Student $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (Student $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    }),
            ]);
    }
}
