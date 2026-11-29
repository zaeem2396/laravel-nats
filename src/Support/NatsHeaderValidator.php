<?php

declare(strict_types=1);

namespace LaravelNats\Support;

use LaravelNats\Exceptions\InvalidNatsHeaderException;

/**
 * Validates NATS/HPUB header names and values (ADR-4 / NATS protocol).
 *
 * Names must be non-empty and must not contain CR, LF, colon, or whitespace.
 * Values must not contain CR or LF (multi-value headers use repeated lines).
 */
final class NatsHeaderValidator
{
    /**
     * @param array<string, list<string>> $namedValues
     *
     * @throws InvalidNatsHeaderException
     */
    public static function assertNamedValues(array $namedValues): void
    {
        foreach ($namedValues as $name => $values) {
            self::assertName($name);
            foreach ($values as $value) {
                self::assertValue($name, $value);
            }
        }
    }

    /**
     * @throws InvalidNatsHeaderException
     */
    public static function assertName(string $name): void
    {
        if ($name === '') {
            throw InvalidNatsHeaderException::emptyName();
        }

        if (preg_match('/[\r\n:\s]/', $name) === 1) {
            throw InvalidNatsHeaderException::invalidName($name);
        }
    }

    /**
     * @throws InvalidNatsHeaderException
     */
    public static function assertValue(string $name, string $value): void
    {
        if (preg_match('/[\r\n]/', $value) === 1) {
            throw InvalidNatsHeaderException::invalidValue($name);
        }
    }
}
