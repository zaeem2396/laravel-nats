<?php

declare(strict_types=1);

namespace LaravelNats\Support;

/**
 * Small case-insensitive helpers for NATS/HPUB header arrays.
 *
 * Accepts flat `array<string, string>` (inbound basis payloads) and named-value
 * `array<string, list<string>>` (publish / ADR-4 multi-value) shapes.
 */
final class NatsHeaders
{
    /**
     * @param array<string, string|list<string>> $headers
     */
    public static function has(array $headers, string $name): bool
    {
        return self::findKey($headers, $name) !== null;
    }

    /**
     * First value for the header (case-insensitive), or null when missing/empty.
     *
     * @param array<string, string|list<string>> $headers
     */
    public static function get(array $headers, string $name): ?string
    {
        $values = self::getAll($headers, $name);
        if ($values === []) {
            return null;
        }

        $value = $values[0];

        return $value !== '' ? $value : null;
    }

    /**
     * All values for the header (case-insensitive). Empty when missing.
     *
     * @param array<string, string|list<string>> $headers
     *
     * @return list<string>
     */
    public static function getAll(array $headers, string $name): array
    {
        $key = self::findKey($headers, $name);
        if ($key === null) {
            return [];
        }

        $value = $headers[$key];
        if (is_array($value)) {
            $out = [];
            foreach ($value as $item) {
                if (is_string($item)) {
                    $out[] = $item;
                }
            }

            return $out;
        }

        return [(string) $value];
    }

    /**
     * @param array<string, string> $headers
     *
     * @return array<string, string>
     */
    public static function putIfMissing(array $headers, string $name, ?string $value): array
    {
        if ($name === '' || $value === null || $value === '' || self::has($headers, $name)) {
            return $headers;
        }

        $headers[$name] = $value;

        return $headers;
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    private static function findKey(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $_) {
            if (strcasecmp((string) $key, $name) === 0) {
                return (string) $key;
            }
        }

        return null;
    }
}
