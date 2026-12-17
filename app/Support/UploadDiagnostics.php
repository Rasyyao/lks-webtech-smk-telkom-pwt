<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class UploadDiagnostics
{
    /**
     * Inspect raw PHP upload error codes before Laravel's generic "failed to upload" message hides them.
     *
     * @param  array<string, string>  $fields  Map of input name => human-readable label
     */
    public static function assertUploadsSucceeded(Request $request, array $fields): void
    {
        $errors = [];

        foreach ($fields as $inputName => $label) {
            $file = $request->file($inputName);

            if (! $file instanceof UploadedFile) {
                continue;
            }

            if ($file->isValid()) {
                continue;
            }

            $errors[$inputName] = self::describeError($label, $file->getError(), $file->getClientOriginalName());
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public static function describeError(string $label, int $errorCode, ?string $filename = null): string
    {
        $fileRef = filled($filename) ? "{$label} ({$filename})" : $label;
        $uploadMax = (string) ini_get('upload_max_filesize');
        $postMax = (string) ini_get('post_max_size');
        $iniPath = php_ini_loaded_file() ?: 'php.ini';

        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE => "{$fileRef} exceeds PHP's upload_max_filesize limit (currently {$uploadMax}; post_max_size is {$postMax}). Increase upload_max_filesize = 64M and post_max_size = 128M in {$iniPath}, then restart your PHP server.",
            UPLOAD_ERR_FORM_SIZE => "{$fileRef} exceeds the maximum allowed form upload size.",
            UPLOAD_ERR_PARTIAL => "{$fileRef} was only partially uploaded (UPLOAD_ERR_PARTIAL). Check your connection and try again.",
            UPLOAD_ERR_NO_FILE => "{$fileRef} did not include a file (UPLOAD_ERR_NO_FILE).",
            UPLOAD_ERR_NO_TMP_DIR => "Server temporary upload directory is missing (UPLOAD_ERR_NO_TMP_DIR). Check upload_tmp_dir in {$iniPath}.",
            UPLOAD_ERR_CANT_WRITE => "Server failed to write {$fileRef} to disk (UPLOAD_ERR_CANT_WRITE). Check disk space and permissions.",
            UPLOAD_ERR_EXTENSION => "A PHP extension stopped uploading {$fileRef} (UPLOAD_ERR_EXTENSION).",
            default => "{$fileRef} failed to upload (PHP upload error code {$errorCode}). Current PHP limits: upload_max_filesize={$uploadMax}, post_max_size={$postMax}.",
        };
    }

    public static function serverLimitsSummary(): string
    {
        $uploadMax = (string) ini_get('upload_max_filesize');
        $postMax = (string) ini_get('post_max_size');

        return "PHP server limit: {$uploadMax} per file / {$postMax} total";
    }

    public static function isBelowRecommendedLimit(int $recommendedBytes = 52428800): bool
    {
        return self::parseIniBytes((string) ini_get('upload_max_filesize')) < $recommendedBytes
            || self::parseIniBytes((string) ini_get('post_max_size')) < $recommendedBytes;
    }

    public static function parseIniBytes(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return 0;
        }

        $unit = strtolower(substr($trimmed, -1));
        $number = (float) $trimmed;

        return match ($unit) {
            'g' => (int) ($number * 1024 * 1024 * 1024),
            'm' => (int) ($number * 1024 * 1024),
            'k' => (int) ($number * 1024),
            default => (int) $number,
        };
    }
}
