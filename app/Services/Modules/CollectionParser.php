<?php

namespace App\Services\Modules;

use Illuminate\Validation\ValidationException;

class CollectionParser
{
    /**
     * Parse a Postman v2.1 JSON string and return ordered backend test items.
     *
     * @return list<array{code: string, name: string, sort_order: int}>
     */
    public function parse(string $json): array
    {
        $decoded = json_decode($json, true);

        if (! is_array($decoded) || ! isset($decoded['item']) || ! is_array($decoded['item'])) {
            throw ValidationException::withMessages([
                'collection' => 'Invalid Postman v2.1 collection JSON.',
            ]);
        }

        $requests = [];
        $this->flatten($decoded['item'], $requests);

        if ($requests === []) {
            throw ValidationException::withMessages([
                'collection' => 'Postman collection contains no requests.',
            ]);
        }

        $items = [];
        $seenCodes = [];

        foreach ($requests as $index => $req) {
            $rawName = trim((string) ($req['name'] ?? ''));

            if (preg_match('/^\[([B]\d+)\]\s*(.+)$/i', $rawName, $matches) !== 1) {
                throw ValidationException::withMessages([
                    'collection' => "Request \"{$rawName}\" is missing a valid [B#] code prefix.",
                ]);
            }

            $code = strtoupper($matches[1]);
            $name = trim($matches[2]);

            if (isset($seenCodes[$code])) {
                throw ValidationException::withMessages([
                    'collection' => "Duplicate item code [{$code}] found in collection.",
                ]);
            }

            $seenCodes[$code] = true;
            $items[] = [
                'code' => $code,
                'name' => $name,
                'sort_order' => $index + 1,
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, mixed>  $nodes
     * @param  list<array<string, mixed>>  $acc
     */
    private function flatten(array $nodes, array &$acc): void
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            if (isset($node['item']) && is_array($node['item'])) {
                $this->flatten($node['item'], $acc);
            } elseif (isset($node['request'])) {
                $acc[] = $node;
            }
        }
    }
}
