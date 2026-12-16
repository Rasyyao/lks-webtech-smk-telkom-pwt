<?php

namespace App\Filament\Resources\Modules\RelationManagers;

use App\Enums\ModuleFileType;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Services\Modules\ModuleScheduleService;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class FilesRelationManager extends RelationManager
{
    protected static string $relationship = 'files';

    protected static ?string $title = 'Module Files';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->options([
                        ModuleFileType::Soal->value => 'Soal (PDF / Markdown)',
                        ModuleFileType::Media->value => 'Media',
                        ModuleFileType::Dump->value => 'Database Dump',
                        ModuleFileType::PublicCollection->value => 'Public Collection',
                        ModuleFileType::Collection->value => 'Private Collection',
                        ModuleFileType::PlaywrightSpec->value => 'Playwright Spec',
                        ModuleFileType::ReferenceBackend->value => 'Reference Backend',
                        ModuleFileType::ReferenceFrontend->value => 'Reference Frontend',
                    ])
                    ->required(),
                FileUpload::make('path')
                    ->label('File')
                    ->disk('local')
                    ->visibility('private')
                    ->directory(fn (): string => 'modules/'.$this->getOwnerRecord()->getKey())
                    ->storeFileNamesIn('original_name')
                    ->maxSize(51200)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        return $table
            ->recordTitleAttribute('original_name')
            ->columns([
                TextColumn::make('type')
                    ->badge()
                    ->sortable(),
                TextColumn::make('original_name')
                    ->label('File Name')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Uploaded (WIB)')
                    ->dateTime('d M Y H:i', $displayTimezone)
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Upload file')
                    ->after(function (ModuleFile $record): void {
                        /** @var Module $module */
                        $module = $this->getOwnerRecord();
                        app(ModuleScheduleService::class)->bumpVersionIfNeeded($module, $record->type);
                    }),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->after(function (ModuleFile $record): void {
                        Storage::disk('local')->delete($record->path);

                        /** @var Module $module */
                        $module = $this->getOwnerRecord();
                        app(ModuleScheduleService::class)->bumpVersionIfNeeded($module, $record->type);
                    }),
            ]);
    }
}
