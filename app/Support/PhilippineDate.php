<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;

final class PhilippineDate
{
    private const TIMEZONE = 'Asia/Manila';

    private static function value(DateTimeInterface|string|null $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface || $value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->setTimezone(self::TIMEZONE);
        }

        // Date-only values represent a local Philippine calendar date.
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return CarbonImmutable::parse($value, self::TIMEZONE);
        }

        // Naive database datetime strings are stored as UTC.
        return CarbonImmutable::parse($value, 'UTC')->setTimezone(self::TIMEZONE);
    }

    public static function date(DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->isoFormat('D MMMM YYYY') ?? '—';
    }

    public static function dateWithWeekday(DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->isoFormat('D MMMM YYYY, dddd') ?? '—';
    }

    public static function shortDate(DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->isoFormat('D MMM YYYY') ?? '—';
    }

    public static function dateTime(DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->isoFormat('D MMMM YYYY, h:mm A') ?? '—';
    }

    public static function dateTimeSeconds(DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->isoFormat('D MMMM YYYY, h:mm:ss A') ?? '—';
    }

    public static function time(DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->isoFormat('h:mm A') ?? '—';
    }

    public static function numericDate(DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->format('d/m/Y') ?? '';
    }

    public static function numericDateTime(DateTimeInterface|string|null $value): string
    {
        return self::value($value)?->format('d/m/Y h:i:s A') ?? '';
    }
}
