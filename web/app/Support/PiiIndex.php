<?php

namespace App\Support;

/**
 * Blind index + masking for personal identifiers (NRIC / passport / phone).
 *
 * The value itself is stored encrypted (Laravel `encrypted` cast). To look a person up or
 * enforce uniqueness without decrypting every row, we store HMAC-SHA256(normalised value,
 * PII_INDEX_KEY). The key is separate from APP_KEY and must be backed up separately.
 */
class PiiIndex
{
    /** Strip spaces/dashes and upper-case, so "900101-14-5678" and "900101145678" match. */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $value));

        return $normalized === '' ? null : $normalized;
    }

    public static function hash(?string $value): ?string
    {
        $normalized = self::normalize($value);

        if ($normalized === null) {
            return null;
        }

        $key = (string) config('app.pii_index_key');

        if (strlen($key) < 32) {
            throw new \RuntimeException('PII_INDEX_KEY is missing or shorter than 32 characters.');
        }

        return hash_hmac('sha256', $normalized, $key);
    }

    /** Show only the last $visible characters, e.g. "••••••••5678". */
    public static function mask(?string $value, int $visible = 4): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $length = mb_strlen($value);

        if ($length <= $visible) {
            return str_repeat('•', $length);
        }

        return str_repeat('•', $length - $visible).mb_substr($value, -$visible);
    }
}
