<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/Env.php';

\Core\Env::load(__DIR__ . '/../.env');

$db = require __DIR__ . '/../config/database.php';
$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    $db['host'],
    (int) $db['port'],
    $db['name'],
    $db['charset']
);

$sourceFile = isset($argv[1]) && is_string($argv[1]) && trim($argv[1]) !== ''
    ? trim($argv[1])
    : (__DIR__ . '/../agent-tools/01e4589c-affb-4305-b9e5-d62068988655.txt');
if (!is_file($sourceFile)) {
    fwrite(STDERR, "Source file not found: {$sourceFile}\n");
    exit(1);
}

$content = (string) file_get_contents($sourceFile);
$lines = preg_split('/\R/u', $content) ?: [];

$entries = [];
$current = null;

foreach ($lines as $lineRaw) {
    $line = trim($lineRaw);
    if ($line === '') {
        continue;
    }

    if (preg_match('/^###\s+(.+)$/u', $line, $m)) {
        if ($current !== null && ($current['title'] ?? '') !== '') {
            $entries[] = $current;
        }
        $title = trim((string) $m[1]);
        $title = preg_replace('/^\d+\.\s*/u', '', $title) ?? $title;
        $current = [
            'title' => $title,
            'director' => '',
            'actors' => '',
            'genre' => '',
            'country' => '',
            'release_date' => null,
            'duration' => null,
            'description' => '',
        ];
        continue;
    }

    if ($current === null) {
        continue;
    }

    if (preg_match('/^-+\s*Đạo diễn:\s*(.+)$/iu', $line, $m)) {
        $current['director'] = trim((string) $m[1]);
        continue;
    }
    if (preg_match('/^-+\s*Diễn viên(?:\s*\(.*\))?:\s*(.+)$/iu', $line, $m)) {
        $current['actors'] = trim((string) $m[1]);
        continue;
    }
    if (preg_match('/^-+\s*Thể loại:\s*(.+)$/iu', $line, $m)) {
        $current['genre'] = trim((string) $m[1]);
        continue;
    }
    if (preg_match('/^-+\s*Quốc gia:\s*(.+)$/iu', $line, $m)) {
        $current['country'] = trim((string) $m[1]);
        continue;
    }
    if (preg_match('/^-+\s*Ngày (?:công chiếu|chiếu):\s*(.+)$/iu', $line, $m)) {
        $current['release_date'] = trim((string) $m[1]);
        continue;
    }
    if (preg_match('/^-+\s*Thời lượng:\s*(.+)$/iu', $line, $m)) {
        $current['duration'] = trim((string) $m[1]);
        continue;
    }

    if ($current['description'] === '' && !str_starts_with($line, '#') && !str_starts_with($line, '- ')) {
        $current['description'] = $line;
    }
}

if ($current !== null && ($current['title'] ?? '') !== '') {
    $entries[] = $current;
}

if ($entries === []) {
    fwrite(STDERR, "No entries parsed.\n");
    exit(1);
}

$toDate = static function (?string $raw): ?string {
    if ($raw === null) {
        return null;
    }
    $s = trim($raw);
    if ($s === '' || stripos($s, 'dang cap nhat') !== false) {
        return null;
    }
    if (preg_match('/(\d{2})\/(\d{2})\/(\d{4})/u', $s, $m)) {
        return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
    }
    if (preg_match('/thang\s*(\d{1,2}).*?(\d{4})/iu', $s, $m)) {
        return sprintf('%04d-%02d-01', (int) $m[2], (int) $m[1]);
    }
    if (preg_match('/cuoi nam\s*(\d{4})/iu', $s, $m)) {
        return sprintf('%04d-12-01', (int) $m[1]);
    }
    if (preg_match('/(\d{4})/u', $s, $m)) {
        return sprintf('%04d-01-01', (int) $m[1]);
    }
    return null;
};

$toDuration = static function (?string $raw): ?int {
    if ($raw === null) {
        return null;
    }
    if (preg_match('/(\d{2,3})/u', $raw, $m)) {
        return (int) $m[1];
    }
    return null;
};

$pickGenre = static function (string $genreText): string {
    $first = trim(explode(',', $genreText)[0] ?? '');
    if ($first === '') {
        return 'Khac';
    }
    return mb_convert_case($first, MB_CASE_TITLE, 'UTF-8');
};

try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    fwrite(STDERR, "DB connection failed: " . $e->getMessage() . "\n");
    exit(1);
}

$genreIdByName = [];
$genreRows = $pdo->query('SELECT id, name FROM genres')->fetchAll();
foreach ($genreRows as $g) {
    $genreIdByName[mb_strtolower((string) $g['name'], 'UTF-8')] = (int) $g['id'];
}

$selectMovie = $pdo->prepare('SELECT id FROM movies WHERE LOWER(name) = LOWER(:name) LIMIT 1');
$insertGenre = $pdo->prepare('INSERT INTO genres (name, description, status) VALUES (:name, :description, 1)');
$insertMovie = $pdo->prepare(
    'INSERT INTO movies (genre_id, name, director, actors, description, thumbnail, trailer_url, release_date, duration, country, age_rating, status)
     VALUES (:genre_id, :name, :director, :actors, :description, :thumbnail, :trailer_url, :release_date, :duration, :country, :age_rating, 1)'
);

$inserted = 0;
$skipped = 0;
$genreCreated = 0;

foreach ($entries as $entry) {
    $title = trim((string) ($entry['title'] ?? ''));
    if ($title === '' || mb_strlen($title, 'UTF-8') < 2) {
        $skipped++;
        continue;
    }

    $selectMovie->execute(['name' => $title]);
    if ($selectMovie->fetch()) {
        $skipped++;
        continue;
    }

    $genreName = $pickGenre((string) ($entry['genre'] ?? ''));
    $genreKey = mb_strtolower($genreName, 'UTF-8');
    if (!isset($genreIdByName[$genreKey])) {
        $insertGenre->execute([
            'name' => $genreName,
            'description' => 'Imported from Zalopay article',
        ]);
        $genreIdByName[$genreKey] = (int) $pdo->lastInsertId();
        $genreCreated++;
    }

    $insertMovie->execute([
        'genre_id' => $genreIdByName[$genreKey],
        'name' => $title,
        'director' => trim((string) ($entry['director'] ?? '')) ?: null,
        'actors' => trim((string) ($entry['actors'] ?? '')) ?: null,
        'description' => trim((string) ($entry['description'] ?? '')) ?: null,
        'thumbnail' => null,
        'trailer_url' => null,
        'release_date' => $toDate((string) ($entry['release_date'] ?? '')),
        'duration' => $toDuration((string) ($entry['duration'] ?? '')),
        'country' => trim((string) ($entry['country'] ?? '')) ?: null,
        'age_rating' => null,
    ]);
    $inserted++;
}

echo "Parsed: " . count($entries) . PHP_EOL;
echo "Inserted movies: {$inserted}" . PHP_EOL;
echo "Skipped (duplicate/invalid): {$skipped}" . PHP_EOL;
echo "Created genres: {$genreCreated}" . PHP_EOL;

