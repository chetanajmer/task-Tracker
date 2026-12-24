<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/** Days are plain "Y-m-d" strings everywhere, in the office's own time zone. */
class Days
{
    public static function today(): string
    {
        return now()->toDateString();
    }

    public static function add(string $day, int $n): string
    {
        return Carbon::parse($day)->addDays($n)->toDateString();
    }

    public static function between(string $a, string $b): int
    {
        return (int) Carbon::parse($a)->diffInDays(Carbon::parse($b));
    }

    /** Reads a day from the address bar and falls back when it is not a real date. */
    public static function read(mixed $value, ?string $fallback = null): string
    {
        $ok = is_string($value) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);

        return $ok ? $value : ($fallback ?? self::today());
    }

    public static function isOff(string $day): bool
    {
        $off = Setting::read('off_days');

        return $off !== '' && in_array((string) Carbon::parse($day)->dayOfWeek, explode(',', $off), true);
    }

    public static function nextWorking(string $day): string
    {
        for ($i = 1; $i < 7; $i++) {
            if (! self::isOff($next = self::add($day, $i))) {
                return $next;
            }
        }

        return self::add($day, 1);
    }

    public static function name(string $day): string
    {
        return match ($day) {
            self::today() => 'Today',
            self::add(self::today(), -1) => 'Yesterday',
            self::add(self::today(), 1) => 'Tomorrow',
            default => Carbon::parse($day)->format('l'),
        };
    }

    public static function show(string $day, string $format = 'D, j M'): string
    {
        return Carbon::parse($day)->format($format);
    }

    /** True once it is past the time by which reports are expected. */
    public static function reportsDue(string $day): bool
    {
        return $day < self::today() || ($day === self::today() && now()->format('H:i') >= Setting::read('report_by'));
    }
}
