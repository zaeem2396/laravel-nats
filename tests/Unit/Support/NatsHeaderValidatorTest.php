<?php

declare(strict_types=1);

use LaravelNats\Exceptions\InvalidNatsHeaderException;
use LaravelNats\Support\NatsHeaderValidator;

it('accepts valid named values', function (): void {
    NatsHeaderValidator::assertNamedValues([
        'X-Request-Id' => ['abc'],
        'BREAKFAST' => ['donut', 'eggs'],
    ]);

    expect(true)->toBeTrue();
});

it('rejects empty header names', function (): void {
    expect(fn () => NatsHeaderValidator::assertName(''))
        ->toThrow(InvalidNatsHeaderException::class, 'non-empty');
});

it('rejects header names with whitespace, colon, or newlines', function (string $name): void {
    expect(fn () => NatsHeaderValidator::assertName($name))
        ->toThrow(InvalidNatsHeaderException::class, 'Invalid NATS header name');
})->with([
    'space' => ['X Request'],
    'colon' => ['X:Request'],
    'cr' => ["X\rRequest"],
    'lf' => ["X\nRequest"],
    'tab' => ["X\tRequest"],
]);

it('rejects header values with CR or LF', function (string $value): void {
    expect(fn () => NatsHeaderValidator::assertValue('X-Trace', $value))
        ->toThrow(InvalidNatsHeaderException::class, 'Invalid NATS header value');
})->with([
    'cr' => ["bad\rvalue"],
    'lf' => ["bad\nvalue"],
]);
