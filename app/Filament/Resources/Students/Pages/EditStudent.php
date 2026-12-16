<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Students\StudentResource;
use App\Models\Student;
use App\Services\Students\AccessCodeService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('replaceAccessCode')
                ->label('Replace access code')
                ->icon(Heroicon::OutlinedKey)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Replace access code')
                ->modalDescription('The old access code and any remembered sessions for this student will stop working immediately.')
                ->action(function (): void {
                    /** @var Student $student */
                    $student = $this->getRecord();
                    $newCode = app(AccessCodeService::class)->replaceCode($student);

                    Notification::make()
                        ->title('Access code replaced')
                        ->body("New access code for {$student->name}: {$newCode} — copy it now; it will not be shown again.")
                        ->success()
                        ->persistent()
                        ->send();
                }),
        ];
    }
}
