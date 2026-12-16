<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\Settings\EventSettingsService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/**
 * @property-read Schema $form
 */
class EventSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Event Settings';

    protected static ?string $title = 'Event Settings';

    protected static ?string $slug = 'event-settings';

    protected string $view = 'filament.pages.event-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $setting = Setting::current();

        $this->form->fill([
            'event_name' => $setting->event_name,
            'event_at' => $setting->event_at?->utc()->toDateTimeString(),
            'final_deadline_at' => $setting->final_deadline_at?->utc()->toDateTimeString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        return $schema
            ->components([
                TextInput::make('event_name')
                    ->label('Event name')
                    ->required()
                    ->maxLength(255),
                DateTimePicker::make('event_at')
                    ->label('Event date & time (WIB)')
                    ->timezone($displayTimezone)
                    ->seconds(false)
                    ->required(),
                DateTimePicker::make('final_deadline_at')
                    ->label('Final submission deadline (WIB)')
                    ->helperText('Required before publishing any module. Default target: 17 January 2027.')
                    ->timezone($displayTimezone)
                    ->seconds(false)
                    ->required(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $appTimezone = (string) config('app.timezone', 'UTC');

        try {
            app(EventSettingsService::class)->updateEventDates(
                eventName: (string) $state['event_name'],
                eventAtUtc: Carbon::parse((string) $state['event_at'], $appTimezone)->utc(),
                finalDeadlineAtUtc: filled($state['final_deadline_at'] ?? null)
                    ? Carbon::parse((string) $state['final_deadline_at'], $appTimezone)->utc()
                    : null,
            );
        } catch (ValidationException $e) {
            $prefixed = [];

            foreach ($e->errors() as $key => $messages) {
                $prefixed["data.{$key}"] = $messages;
            }

            throw ValidationException::withMessages($prefixed);
        }

        Notification::make()
            ->title('Event settings saved')
            ->success()
            ->send();
    }
}
