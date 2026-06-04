<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

final class ChatbotLogCommand extends Command
{
    protected $signature = 'chatbot:log
                            {--tail=40 : Số dòng gần nhất}
                            {--event= : Lọc theo event (vd: chatbot.turn)}
                            {--follow : Theo dõi realtime (Ctrl+C dừng)}
                            {--date= : Ngày log YYYY-MM-DD (mặc định hôm nay)}
                            {--json : In full JSON context}';

    protected $description = 'Xem log chatbot trong laravel.log (lọc event chatbot.*)';

    public function handle(): int
    {
        $path = $this->resolveLogPath();
        if ($path === null || ! is_file($path)) {
            $this->error('Chưa có file log. Gửi vài câu hỏi qua chatbot trước.');
            $this->line('Kỳ vọng: ' . storage_path('logs/laravel.log'));
            $this->line('Hoặc:   ' . storage_path('logs/laravel-' . date('Y-m-d') . '.log'));

            return self::FAILURE;
        }

        $this->line('<info>File:</info> ' . $path);

        if ($this->option('follow')) {
            return $this->follow($path);
        }

        $this->printTail($path);

        return self::SUCCESS;
    }

    private function resolveLogPath(): ?string
    {
        $date = (string) ($this->option('date') ?: date('Y-m-d'));

        $candidates = [
            storage_path('logs/laravel-' . $date . '.log'),
            storage_path('logs/laravel.log'),
            storage_path('logs/chatbot-' . $date . '.log'),
            storage_path('logs/chatbot.log'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $files = array_merge(
            glob(storage_path('logs/laravel-*.log')) ?: [],
            glob(storage_path('logs/chatbot-*.log')) ?: []
        );
        if ($files === []) {
            return null;
        }
        rsort($files);

        return $files[0];
    }

    private function printTail(string $path): void
    {
        $tail      = max(1, (int) $this->option('tail'));
        $onlyEvent = trim((string) $this->option('event'));
        $asJson    = (bool) $this->option('json');

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if (! is_array($lines)) {
            $this->warn('Không đọc được file log.');

            return;
        }

        $matched = [];
        foreach ($lines as $line) {
            if (! str_contains($line, 'chatbot.')) {
                continue;
            }
            $parsed = $this->parseLine($line);
            if ($parsed === null) {
                continue;
            }
            if ($onlyEvent !== '' && $parsed['event'] !== $onlyEvent) {
                continue;
            }
            $matched[] = $parsed;
        }

        $slice = array_slice($matched, -$tail);
        if ($slice === []) {
            $this->warn('Không có dòng log chatbot nào' . ($onlyEvent !== '' ? " (event={$onlyEvent})" : '') . '.');

            return;
        }

        foreach ($slice as $row) {
            $this->renderRow($row, $asJson);
        }

        $this->newLine();
        $this->comment('Gợi ý: php artisan chatbot:log --follow --event=chatbot.turn');
    }

    private function follow(string $path): int
    {
        $onlyEvent = trim((string) $this->option('event'));
        $asJson    = (bool) $this->option('json');

        $this->comment('Đang theo dõi… (Ctrl+C để dừng)');

        $offset = filesize($path) ?: 0;

        while (true) {
            clearstatcache(true, $path);
            $size = filesize($path);
            if ($size === false) {
                sleep(1);
                continue;
            }

            if ($size < $offset) {
                $offset = 0;
            }

            if ($size > $offset) {
                $fh = fopen($path, 'rb');
                if ($fh !== false) {
                    fseek($fh, $offset);
                    while (($line = fgets($fh)) !== false) {
                        $line = rtrim($line, "\r\n");
                        if (! str_contains($line, 'chatbot.')) {
                            continue;
                        }
                        $parsed = $this->parseLine($line);
                        if ($parsed === null) {
                            continue;
                        }
                        if ($onlyEvent !== '' && $parsed['event'] !== $onlyEvent) {
                            continue;
                        }
                        $this->renderRow($parsed, $asJson);
                    }
                    $offset = ftell($fh);
                    fclose($fh);
                }
            }

            usleep(400000);
        }
    }

    /**
     * @return array{time: string, level: string, event: string, context: array<string, mixed>}|null
     */
    private function parseLine(string $line): ?array
    {
        if (! preg_match(
            '/^\[([^\]]+)\]\s+\S+\.(\w+):\s+(\S+)\s+(.+)$/',
            $line,
            $m
        )) {
            return null;
        }

        $json = json_decode($m[4], true);

        return [
            'time'    => $m[1],
            'level'   => $m[2],
            'event'   => $m[3],
            'context' => is_array($json) ? $json : ['raw' => $m[4]],
        ];
    }

    /**
     * @param array{time: string, level: string, event: string, context: array<string, mixed>} $row
     */
    private function renderRow(array $row, bool $asJson): void
    {
        if ($asJson) {
            $this->line(json_encode($row, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

            return;
        }

        $ctx = $row['context'];
        $head = sprintf(
            '<fg=cyan>%s</> <comment>%s</>',
            $row['time'],
            $row['event']
        );

        if ($row['event'] === 'chatbot.turn') {
            $head .= sprintf(
                ' intent=<info>%s</info> classifier=%s cards=%s',
                (string) ($ctx['intent'] ?? ''),
                (string) ($ctx['classifier'] ?? ''),
                (string) ($ctx['cards'] ?? '0')
            );
            $this->line($head);
            $this->line('  user: ' . (string) ($ctx['message'] ?? ''));
            $slots = $ctx['slots'] ?? [];
            if (is_array($slots) && $slots !== []) {
                $slotBrief = array_filter([
                    'movie' => $slots['movie_title'] ?? '',
                    'date'  => $slots['date_text'] ?? '',
                    'time'  => $slots['time_preset'] ?? ($slots['time_text'] ?? ''),
                    'range' => $slots['range_mode'] ?? '',
                    'genre' => $slots['genre'] ?? '',
                ], static fn ($v): bool => trim((string) $v) !== '');
                if ($slotBrief !== []) {
                    $this->line('  slots: ' . json_encode($slotBrief, JSON_UNESCAPED_UNICODE));
                }
            }
            $preview = (string) ($ctx['response_preview'] ?? '');
            if ($preview !== '') {
                $this->line('  bot: ' . str_replace("\n", ' ', mb_substr($preview, 0, 160)));
            }

            return;
        }

        if ($row['event'] === 'chatbot.browse' || $row['event'] === 'chatbot.browse.result') {
            $this->line($head . ' ' . json_encode($ctx, JSON_UNESCAPED_UNICODE));

            return;
        }

        $this->line($head);
        $brief = json_encode($ctx, JSON_UNESCAPED_UNICODE);
        if (mb_strlen($brief) > 220) {
            $brief = mb_substr($brief, 0, 217) . '…';
        }
        $this->line('  ' . $brief);
    }
}
