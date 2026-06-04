<?php

declare(strict_types=1);

/**
 * Usage:
 *   php scripts/tmdb_log_viewer.php
 *   php scripts/tmdb_log_viewer.php --tail=40
 *   php scripts/tmdb_log_viewer.php --event=chatbot.tmdb.persist
 */

$logFile = __DIR__ . '/../storage_chatbot.log';
if (!is_file($logFile)) {
    fwrite(STDERR, "Log file not found: {$logFile}\n");
    exit(1);
}

$tail = 30;
$onlyEvent = '';
foreach ($argv as $arg) {
    if (preg_match('/^--tail=(\d+)$/', $arg, $m)) {
        $tail = max(1, (int) $m[1]);
    }
    if (preg_match('/^--event=(.+)$/', $arg, $m)) {
        $onlyEvent = trim((string) $m[1]);
    }
}

$lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (!is_array($lines) || $lines === []) {
    fwrite(STDOUT, "No logs.\n");
    exit(0);
}

$rows = [];
foreach ($lines as $line) {
    if (!str_contains($line, 'chatbot.tmdb.response') && !str_contains($line, 'chatbot.tmdb.persist')) {
        continue;
    }

    if (!preg_match('/^(\S+)\s+(chatbot\.tmdb\.(?:response|persist))\s+(.+)$/', $line, $m)) {
        continue;
    }

    $ts = $m[1];
    $event = $m[2];
    if ($onlyEvent !== '' && $onlyEvent !== $event) {
        continue;
    }
    $json = json_decode($m[3], true);
    if (!is_array($json)) {
        continue;
    }

    if ($event === 'chatbot.tmdb.response') {
        $query = $json['query'] ?? [];
        $rows[] = [
            'time' => $ts,
            'event' => $event,
            'endpoint' => (string) ($json['endpoint'] ?? ''),
            'keyword' => (string) ($query['keyword'] ?? ''),
            'genre' => (string) ($query['genre'] ?? ''),
            'actor' => (string) ($query['actor'] ?? ''),
            'director' => (string) ($query['director'] ?? ''),
            'country' => (string) ($query['country'] ?? ''),
            'count' => (string) ((int) ($json['result_count'] ?? 0)),
            'inserted' => '-',
            'existing' => '-',
        ];
    } else {
        $insertedMovies = is_array($json['inserted_movies'] ?? null) ? $json['inserted_movies'] : [];
        $existingMovies = is_array($json['existing_movies'] ?? null) ? $json['existing_movies'] : [];
        $insertedNames = implode(', ', array_map(static fn(array $r): string => (string) ($r['name'] ?? ''), array_slice($insertedMovies, 0, 3)));
        $existingNames = implode(', ', array_map(static fn(array $r): string => (string) ($r['name'] ?? ''), array_slice($existingMovies, 0, 3)));
        $rows[] = [
            'time' => $ts,
            'event' => $event,
            'endpoint' => '-',
            'keyword' => '-',
            'genre' => '-',
            'actor' => '-',
            'director' => '-',
            'country' => '-',
            'count' => (string) ((int) ($json['input_count'] ?? 0)),
            'inserted' => (string) ((int) ($json['inserted'] ?? 0)) . ($insertedNames !== '' ? ' [' . $insertedNames . ']' : ''),
            'existing' => (string) count($existingMovies) . ($existingNames !== '' ? ' [' . $existingNames . ']' : ''),
        ];
    }
}

if ($rows === []) {
    fwrite(STDOUT, "No TMDB logs found.\n");
    exit(0);
}

$rows = array_slice($rows, -$tail);

$headers = ['time', 'event', 'endpoint', 'keyword', 'genre', 'actor', 'director', 'country', 'count', 'inserted', 'existing'];
$widths = [];
foreach ($headers as $h) {
    $widths[$h] = strlen($h);
}
foreach ($rows as $r) {
    foreach ($headers as $h) {
        $len = strlen((string) ($r[$h] ?? ''));
        if ($len > $widths[$h]) {
            $widths[$h] = min($len, 60);
        }
    }
}

$formatCell = static function (string $v, int $w): string {
    if (strlen($v) > $w) {
        return substr($v, 0, max(0, $w - 1)) . '…';
    }
    return str_pad($v, $w, ' ');
};

$lineOut = [];
foreach ($headers as $h) {
    $lineOut[] = $formatCell($h, $widths[$h]);
}
echo implode(' | ', $lineOut) . PHP_EOL;
echo str_repeat('-', array_sum($widths) + (3 * (count($headers) - 1))) . PHP_EOL;

foreach ($rows as $r) {
    $parts = [];
    foreach ($headers as $h) {
        $parts[] = $formatCell((string) ($r[$h] ?? ''), $widths[$h]);
    }
    echo implode(' | ', $parts) . PHP_EOL;
}

