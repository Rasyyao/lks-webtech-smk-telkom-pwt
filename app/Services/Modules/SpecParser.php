<?php

namespace App\Services\Modules;

use App\Enums\TestItemPart;
use Illuminate\Validation\ValidationException;

class SpecParser
{
    /**
     * Parse a Playwright .spec.ts/.spec.js file and extract [F#] and [C#] test items.
     *
     * @return list<array{code: string, name: string, part: TestItemPart, sort_order: int}>
     */
    public function parse(string $source): array
    {
        preg_match_all('/\btest\s*\(\s*([\'"])(.*?)\1/s', $source, $matches, PREG_SET_ORDER);

        if ($matches === []) {
            throw ValidationException::withMessages([
                'spec' => 'Playwright spec contains no test() definitions.',
            ]);
        }

        $items = [];
        $seen = [];

        foreach ($matches as $index => $match) {
            $rawTitle = trim($match[2]);

            if (preg_match('/^\[([FC]\d+)\]\s*(.+)$/i', $rawTitle, $codeMatch) !== 1) {
                throw ValidationException::withMessages([
                    'spec' => "Test \"{$rawTitle}\" is missing a valid [F#] or [C#] code prefix.",
                ]);
            }

            $code = strtoupper($codeMatch[1]);
            $name = trim($codeMatch[2]);

            if (isset($seen[$code])) {
                throw ValidationException::withMessages([
                    'spec' => "Duplicate item code [{$code}] found in Playwright spec.",
                ]);
            }

            $seen[$code] = true;
            $part = str_starts_with($code, 'C')
                ? TestItemPart::Connection
                : TestItemPart::Frontend;

            $items[] = [
                'code' => $code,
                'name' => $name,
                'part' => $part,
                'sort_order' => $index + 1,
            ];
        }

        return $items;
    }
}
