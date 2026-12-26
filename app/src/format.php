<?php

declare(strict_types=1);

// Persian formatting without the intl extension, which shared hosts often lack.

function fa_digits($value): string
{
    return strtr((string) $value, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
                                   '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

function format_duration(int $seconds): string
{
    return fa_digits(intdiv($seconds, 60) . ':' . sprintf('%02d', $seconds % 60));
}

/** A UTC DATETIME from the database as a Jalali date, e.g. "۱۰ آذر ۱۴۰۵". */
function format_date(string $utc): string
{
    static $months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
                      'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

    // date_default_timezone_get() is Asia/Tehran (bootstrap.php).
    $date = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(date_default_timezone_get()));
    [$year, $month, $day] = gregorian_to_jalali(
        (int) $date->format('Y'),
        (int) $date->format('n'),
        (int) $date->format('j')
    );

    return fa_digits($day) . ' ' . $months[$month - 1] . ' ' . fa_digits($year);
}

/** The well-known jdf arithmetic. Returns [year, month, day]. */
function gregorian_to_jalali(int $gy, int $gm, int $gd): array
{
    $daysBeforeMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $leapYear = $gm > 2 ? $gy + 1 : $gy;
    $days = 355666 + 365 * $gy + intdiv($leapYear + 3, 4) - intdiv($leapYear + 99, 100)
        + intdiv($leapYear + 399, 400) + $gd + $daysBeforeMonth[$gm - 1];

    $jy = -1595 + 33 * intdiv($days, 12053);
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }

    return $days < 186
        ? [$jy, 1 + intdiv($days, 31), 1 + $days % 31]
        : [$jy, 7 + intdiv($days - 186, 30), 1 + ($days - 186) % 30];
}
