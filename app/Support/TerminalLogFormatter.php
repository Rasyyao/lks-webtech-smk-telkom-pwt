<?php

namespace App\Support;

class TerminalLogFormatter
{
    /**
     * Parse raw terminal.log output into structured rows for readable UI rendering.
     *
     * @return list<array{
     *     line: int,
     *     time: ?string,
     *     type: string,
     *     text: string,
     *     stage: ?string,
     *     status: ?string,
     *     duration_ms: ?int
     * }>
     */
    public static function parse(string $rawLog): array
    {
        if (trim($rawLog) === '') {
            return [];
        }

        $rows = [];
        $lineNumber = 0;

        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $rawLog)) as $rawLine) {
            $trimmed = trim($rawLine);
            if ($trimmed === '') {
                continue;
            }

            $lineNumber++;
            $time = null;
            $body = $trimmed;

            if (preg_match('/^\[(\d{2}:\d{2}:\d{2}\s+WIB)\]\s*(.*)$/', $trimmed, $match) === 1) {
                $time = $match[1];
                $body = $match[2];
            }

            // Structured JSON stage event from grader stdout
            if (str_starts_with($body, '{')) {
                $decoded = json_decode($body, true);
                if (is_array($decoded) && ($decoded['event'] ?? null) === 'stage' && isset($decoded['name'], $decoded['status'])) {
                    $stageName = (string) $decoded['name'];
                    $status = (string) $decoded['status'];
                    $durationMs = isset($decoded['duration_ms']) ? (int) $decoded['duration_ms'] : null;

                    $rows[] = [
                        'line' => $lineNumber,
                        'time' => $time,
                        'type' => 'stage',
                        'text' => str_replace('_', ' ', $stageName),
                        'stage' => $stageName,
                        'status' => $status,
                        'duration_ms' => $durationMs,
                    ];

                    continue;
                }
            }

            $type = 'output';
            if (str_starts_with($body, '===') && str_ends_with($body, '===')) {
                $type = 'banner';
                $body = trim($body, '= ');
            } elseif (str_starts_with($body, '$ ')) {
                $type = 'command';
            } elseif (str_starts_with($body, 'Data dir:')) {
                $type = 'meta';
            } elseif (
                str_starts_with($body, '[stderr]')
                || str_starts_with($body, '[error]')
                || str_starts_with($body, '[exception]')
            ) {
                $type = 'error';
            } elseif (str_starts_with($body, '[result]')) {
                $type = 'result';
            }

            $rows[] = [
                'line' => $lineNumber,
                'time' => $time,
                'type' => $type,
                'text' => $body,
                'stage' => null,
                'status' => null,
                'duration_ms' => null,
            ];
        }

        return $rows;
    }
}
