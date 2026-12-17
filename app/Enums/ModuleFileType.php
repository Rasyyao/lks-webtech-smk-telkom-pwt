<?php

namespace App\Enums;

enum ModuleFileType: string
{
    case Soal = 'soal';
    case Media = 'media';
    case Dump = 'dump';
    case PublicCollection = 'public_collection';
    case Collection = 'collection';
    case PlaywrightSpec = 'playwright_spec';
    case ReferenceBackend = 'reference_backend';
    case ReferenceFrontend = 'reference_frontend';

    public function isPublic(): bool
    {
        return in_array($this, [
            self::Soal,
            self::Media,
            self::Dump,
            self::PublicCollection,
        ], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Soal => 'Soal & Design (PDF)',
            self::Media => 'Media Package (ZIP)',
            self::Dump => 'Database Dump (.sql)',
            self::PublicCollection => 'Postman Collection (JSON)',
            self::Collection => 'Grading Collection (Private)',
            self::PlaywrightSpec => 'Playwright Spec (Private)',
            self::ReferenceBackend => 'Reference Backend (Private)',
            self::ReferenceFrontend => 'Reference Frontend (Private)',
        };
    }

    /**
     * @return list<self>
     */
    public static function publicCases(): array
    {
        return [
            self::Soal,
            self::Media,
            self::Dump,
            self::PublicCollection,
        ];
    }

    /**
     * @return list<self>
     */
    public static function privateCases(): array
    {
        return [
            self::Collection,
            self::PlaywrightSpec,
            self::ReferenceBackend,
            self::ReferenceFrontend,
        ];
    }
}
