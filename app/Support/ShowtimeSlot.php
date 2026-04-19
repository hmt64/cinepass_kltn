<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Ghép ngày chiếu + giờ chiếu (DB) và so sánh theo múi giờ rạp — tránh lệch UTC vs giờ VN.
 */
final class ShowtimeSlot
{
    public static function cinemaTimezone(): string
    {
        $tz = (string) config('cinepass.cinema_timezone', 'Asia/Ho_Chi_Minh');

        return $tz !== '' ? $tz : 'Asia/Ho_Chi_Minh';
    }

    /** @return Carbon|null null nếu không đọc được ngày/giờ */
    public static function startAt(mixed $ngayChieu, mixed $thoiGianChieu, ?string $timezone = null): ?Carbon
    {
        $tz = $timezone ?? self::cinemaTimezone();
        $date = self::normalizeDate($ngayChieu);
        $time = self::normalizeTime($thoiGianChieu);
        if ($date === null || $time === null) {
            return null;
        }

        try {
            return Carbon::parse($date.' '.$time, $tz);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function hasStarted(mixed $ngayChieu, mixed $thoiGianChieu, ?string $timezone = null): bool
    {
        $start = self::startAt($ngayChieu, $thoiGianChieu, $timezone);
        if ($start === null) {
            return false;
        }

        return $start->lte(Carbon::now($start->getTimezone()));
    }

    private static function normalizeDate(mixed $v): ?string
    {
        if ($v instanceof DateTimeInterface) {
            return Carbon::instance($v)->format('Y-m-d');
        }
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $s, $m)) {
            return $m[1];
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})#', $s, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        return null;
    }

    private static function normalizeTime(mixed $v): ?string
    {
        if ($v instanceof DateTimeInterface) {
            return Carbon::instance($v)->format('H:i:s');
        }
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }
        if (preg_match('/\d{4}-\d{2}-\d{2}\s+(\d{1,2}:\d{2}(?::\d{2})?)/', $s, $m)) {
            $t = $m[1];

            return strlen($t) === 5 ? $t.':00' : $t;
        }
        if (preg_match('/^(\d{1,2}:\d{2}(?::\d{2})?)$/', $s, $m)) {
            $t = $m[1];

            return strlen($t) === 5 ? $t.':00' : $t;
        }
        if (preg_match('/(\d{1,2}:\d{2}(?::\d{2})?)/', $s, $m)) {
            $t = $m[1];

            return strlen($t) === 5 ? $t.':00' : $t;
        }

        return null;
    }
}
