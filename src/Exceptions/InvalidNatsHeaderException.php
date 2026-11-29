<?php

declare(strict_types=1);

namespace LaravelNats\Exceptions;

/**
 * Thrown when a NATS/HPUB header name or value violates protocol rules.
 */
final class InvalidNatsHeaderException extends NatsException
{
    public static function emptyName(): self
    {
        return new self('NATS header names must be non-empty.');
    }

    public static function invalidName(string $name): self
    {
        return new self(sprintf(
            'Invalid NATS header name "%s": names must not contain CR, LF, colon, or whitespace.',
            $name,
        ));
    }

    public static function invalidValue(string $name): self
    {
        return new self(sprintf(
            'Invalid NATS header value for "%s": values must not contain CR or LF.',
            $name,
        ));
    }
}
