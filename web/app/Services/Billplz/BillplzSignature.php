<?php

namespace App\Services\Billplz;

/**
 * Billplz X-Signature (callback POST and redirect GET).
 *
 * Verified against Billplz's published redirect example (see tests): drop `x_signature`,
 * flatten nested keys (billplz[id] -> billplzid), build "key"+"value" strings, sort those
 * strings ascending (case-insensitive), join with "|", HMAC-SHA256 with the X Signature key (hex).
 */
final class BillplzSignature
{
    /** @param array<string, mixed> $params */
    public static function sign(array $params, string $key): string
    {
        $pairs = [];
        foreach (self::flatten($params) as $name => $value) {
            if ($name === 'x_signature') {
                continue;
            }
            $pairs[] = $name.$value;
        }

        sort($pairs, SORT_STRING | SORT_FLAG_CASE);

        return hash_hmac('sha256', implode('|', $pairs), $key);
    }

    /** @param array<string, mixed> $params */
    public static function verify(array $params, ?string $provided, string $key): bool
    {
        if ($key === '' || $provided === null || $provided === '') {
            return false;
        }

        return hash_equals(self::sign($params, $key), strtolower($provided));
    }

    /** @return array<string, string> */
    private static function flatten(array $params, string $prefix = ''): array
    {
        $out = [];
        foreach ($params as $k => $v) {
            $name = $prefix.$k;
            if (is_array($v)) {
                $out += self::flatten($v, $name);
            } else {
                $out[$name] = (string) $v;
            }
        }

        return $out;
    }
}
