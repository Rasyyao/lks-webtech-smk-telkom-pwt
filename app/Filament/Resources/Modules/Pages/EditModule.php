<?php

namespace App\Filament\Resources\Modules\Pages;

use App\Enums\ModuleStatus;
use App\Filament\Resources\Modules\ModuleResource;
use App\Models\Module;
use App\Services\Modules\ModuleScheduleService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditModule extends EditRecord
{
    protected static string $resource = ModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label('Publish')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getRecord()->status === ModuleStatus::Draft)
                ->action(function (): void {
                    /** @var Module $module */
                    $module = $this->getRecord();

                    try {
                        app(ModuleScheduleService::class)->publish($module);
                        $this->refreshFormData(['status']);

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
                ->visible(fn (): bool => $this->getRecord()->status !== ModuleStatus::Archived)
                ->action(function (): void {
                    /** @var Module $module */
                    $module = $this->getRecord();
                    app(ModuleScheduleService::class)->archive($module);
                    $this->refreshFormData(['status']);

                    Notification::make()
                        ->title('Module archived')
                        ->success()
                        ->send();
                }),
        ];
    }
}
