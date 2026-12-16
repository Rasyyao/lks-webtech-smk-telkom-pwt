<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Students\StudentResource;
use App\Services\Students\AccessCodeService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected ?string $generatedCode = null;

    protected function handleRecordCreation(array $data): Model
    {
        $result = app(AccessCodeService::class)->createStudent(
            name: $data['name'],
            isActive: (bool) ($data['is_active'] ?? true),
        );

        $this->generatedCode = $result['code'];

        return $result['student'];
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Student created')
            ->body("Access code for {$this->record->name}: {$this->generatedCode} — copy it now; it will not be shown again.")
            ->persistent();
    }
}
