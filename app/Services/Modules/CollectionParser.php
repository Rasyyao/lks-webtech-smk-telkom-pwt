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
     * Create a student-safe Postman v2.1 collection JSON with all endpoints, folders,
     * headers, variables, and sample bodies preserved, while stripping grading test scripts.
     */
    public function sanitizeForStudents(string $json): string
    {
        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            return $json;
        }

        $sanitized = $this->stripEventsRecursively($decoded);

        return (string) json_encode($sanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function stripEventsRecursively(array $node): array
    {
        unset($node['event']);

        if (isset($node['item']) && is_array($node['item'])) {
            $node['item'] = array_map(
                fn (mixed $child): mixed => is_array($child) ? $this->stripEventsRecursively($child) : $child,
                $node['item'],
            );
        }

        return $node;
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
