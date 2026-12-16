<?php

namespace App\Services\Submissions;

use Illuminate\Validation\ValidationException;
use ZipArchive;

class ZipValidator
{
    public const MAX_UNCOMPRESSED_BYTES = 200 * 1024 * 1024; // 200 MB

    public function validateBackend(string $filePath, string $field = 'backend_zip'): void
    {
        $entries = $this->inspectArchive($filePath, $field);

        $required = ['composer.json', 'composer.lock', 'artisan'];
        foreach ($required as $needed) {
            if (! in_array($needed, $entries, true)) {
                $this->fail($field, "Backend ZIP must contain {$needed} at the root.");
            }
        }

        foreach ($entries as $entry) {
            if ($entry === 'vendor' || str_starts_with($entry, 'vendor/')) {
                $this->fail($field, 'Backend ZIP must not include the vendor/ directory.');
            }

            if ($entry === '.env' || str_ends_with($entry, '/.env')) {
                $this->fail($field, 'Backend ZIP must not include a .env file.');
            }
        }
    }

    public function validateFrontend(string $filePath, string $field = 'frontend_zip'): void
    {
        $entries = $this->inspectArchive($filePath, $field);

        $required = ['package.json', 'package-lock.json'];
        foreach ($required as $needed) {
            if (! in_array($needed, $entries, true)) {
                $this->fail($field, "Frontend ZIP must contain {$needed} at the root.");
            }
        }

        foreach ($entries as $entry) {
            if ($entry === 'node_modules' || str_starts_with($entry, 'node_modules/')) {
                $this->fail($field, 'Frontend ZIP must not include the node_modules/ directory.');
            }

            if ($entry === 'dist' || str_starts_with($entry, 'dist/')) {
                $this->fail($field, 'Frontend ZIP must not include the dist/ directory.');
            }

            if ($entry === '.env' || str_ends_with($entry, '/.env')) {
                $this->fail($field, 'Frontend ZIP must not include a .env file.');
            }
        }
    }

    /**
     * @return list<string>
     */
    private function inspectArchive(string $filePath, string $field): array
    {
        $zip = new ZipArchive;
        $opened = $zip->open($filePath);

        if ($opened !== true) {
            $this->fail($field, 'Uploaded file is not a valid ZIP archive.');
        }

        try {
            if ($zip->numFiles === 0) {
                $this->fail($field, 'ZIP archive cannot be empty.');
            }

            $entries = [];
            $totalUncompressed = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);

                if ($stat === false) {
                    $this->fail($field, 'ZIP archive contains an unreadable entry.');
                }

                $name = (string) $stat['name'];

                if ($this->isUnsafePath($name)) {
                    $this->fail($field, "ZIP archive contains an unsafe path: {$name}");
                }

                $opsys = 0;
                $externalAttr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $externalAttr)) {
                    if ($opsys === ZipArchive::OPSYS_UNIX && ((($externalAttr >> 16) & 0170000) === 0120000)) {
                        $this->fail($field, "ZIP archive must not contain symlinks: {$name}");
                    }
                }

                $totalUncompressed += (int) ($stat['size'] ?? 0);
                if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                    $this->fail($field, 'ZIP archive exceeds the maximum uncompressed size limit (200 MB).');
                }

                $entries[] = trim(str_replace('\\', '/', $name), '/');
            }

            return $entries;
        } finally {
            $zip->close();
        }
    }

    private function isUnsafePath(string $name): bool
    {
        $normalized = str_replace('\\', '/', $name);

        if (str_starts_with($normalized, '/') || preg_match('/^[a-zA-Z]:/', $normalized) === 1) {
            return true;
        }

        $segments = explode('/', $normalized);

        return in_array('..', $segments, true);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
