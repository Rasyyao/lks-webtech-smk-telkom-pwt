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
}
