<?php

declare(strict_types=1);

use Basis\Nats\Message\Payload;
use Illuminate\Config\Repository;
use LaravelNats\Exceptions\InvalidNatsHeaderException;
use LaravelNats\Message\MultiHeaderPayload;
use LaravelNats\Support\PublishHeaderBuilder;

function makeHeaderBuilder(array $natsBasis = []): PublishHeaderBuilder
{
    return new PublishHeaderBuilder(new Repository([
        'nats_basis' => array_replace_recursive([
            'correlation' => [
                'inject_on_publish' => false,
            ],
            'trace_context' => [
                'inject_on_publish' => false,
            ],
            'idempotency' => [
                'header_name' => 'Nats-Idempotency-Key',
            ],
        ], $natsBasis),
    ]));
}

it('builds named values and preserves multi-value keys', function (): void {
    $named = makeHeaderBuilder()->buildNamedValues([
        'X-Trace' => ['a', 'b'],
        'X-Single' => 'one',
    ], 'idem-1');

    expect($named['X-Trace'])->toBe(['a', 'b'])
        ->and($named['X-Single'])->toBe(['one'])
        ->and($named['Nats-Idempotency-Key'])->toBe(['idem-1']);
});

it('returns a plain payload when there are no headers', function (): void {
    $payload = makeHeaderBuilder()->toPayload('body');

    expect($payload)->toBeInstanceOf(Payload::class)
        ->and($payload)->not->toBeInstanceOf(MultiHeaderPayload::class)
        ->and($payload->body)->toBe('body');
});

it('returns a MultiHeaderPayload when headers are present', function (): void {
    $payload = makeHeaderBuilder()->toPayload('body', ['X-A' => '1']);

    expect($payload)->toBeInstanceOf(MultiHeaderPayload::class)
        ->and($payload->render())->toContain("X-A: 1\r\n");
});

it('rejects invalid header names before publish', function (): void {
    expect(fn () => makeHeaderBuilder()->buildNamedValues(['Bad Name' => 'x']))
        ->toThrow(InvalidNatsHeaderException::class);
});
