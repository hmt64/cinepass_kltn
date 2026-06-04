<?php

declare(strict_types=1);

if (!function_exists('base_path_url')) {
    function base_path_url(): string
    {
        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $base = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if ($base === '' || $base === '.') {
            return '';
        }

        return $base === '/' ? '' : $base;
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        $base = base_path_url();
        $clean = '/' . ltrim($path, '/');
        return $base . ($clean === '/' ? '' : $clean);
    }
}
