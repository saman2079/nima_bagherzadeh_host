<?php

declare(strict_types=1);

// Validation of submitted admin forms. A bad value throws InvalidArgumentException with a
// Persian message that is shown above the form.

/** Trimmed text of at most $max characters. $source defaults to $_POST. */
function field(string $key, int $max, string $label, bool $required = false, ?array $source = null): string
{
    $value = ($source ?? $_POST)[$key] ?? '';
    $value = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';

    if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $max) {
        throw new InvalidArgumentException("«{$label}» حداکثر " . fa_digits($max) . ' کاراکتر است.');
    }
    if ($required && $value === '') {
        throw new InvalidArgumentException("«{$label}» لازم است.");
    }

    return $value;
}

/** An http(s) address or a path on this site; null when left empty. */
function url_field(string $key, string $label): ?string
{
    $value = field($key, 2000, $label);
    if ($value === '') {
        return null;
    }

    $url = safe_url($value);
    if ($url === null || stripos($url, 'mailto:') === 0) {
        throw new InvalidArgumentException("«{$label}» معتبر نیست (باید با https:// شروع شود).");
    }

    return $url;
}

function number_field(string $key, float $min, float $max, float $default): float
{
    $value = $_POST[$key] ?? null;

    return is_numeric($value) ? min($max, max($min, (float) $value)) : $default;
}

/** A JSON value from a hidden input. */
function json_field(string $key)
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? json_decode($value, false, 128) : null;
}
