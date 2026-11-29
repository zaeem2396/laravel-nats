<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use LaravelNats\Connection\ConnectionManager;
use LaravelNats\Exceptions\InvalidNatsHeaderException;
use LaravelNats\JetStream\BasisJetStreamPublisher;
use LaravelNats\Message\MultiHeaderPayload;
use LaravelNats\Security\SubjectAclChecker;
use LaravelNats\Support\MessageEnvelope;
use LaravelNats\Support\PublishHeaderBuilder;

function jetStreamHeaderConfig(): Repository
{
    return new Repository([
        'nats_basis' => [
            'envelope_version' => 'v1',
            'correlation' => ['inject_on_publish' => false],
            'trace_context' => ['inject_on_publish' => false],
            'idempotency' => ['header_name' => 'Nats-Idempotency-Key'],
            'acl' => ['enabled' => false],
            'default' => 'default',
            'connections' => [
                'default' => ['host' => '127.0.0.1', 'port' => 4222],
            ],
        ],
    ]);
}

it('rejects invalid JetStream headers before connecting', function (): void {
    $config = jetStreamHeaderConfig();
    $publisher = new BasisJetStreamPublisher(
        new ConnectionManager($config),
        $config,
        new SubjectAclChecker($config),
    );

    expect(fn () => $publisher->publish('ORDERS', 'orders.created', ['id' => 1], true, false, [
        'Bad Name' => 'x',
    ]))->toThrow(InvalidNatsHeaderException::class);
});

it('builds the same HPUB payload JetStream publish uses for headers and idempotency', function (): void {
    $config = jetStreamHeaderConfig();
    $builder = new PublishHeaderBuilder($config);

    $envelope = MessageEnvelope::create('orders.created', ['id' => 1], 'v1', 'job-9');
    $body = json_encode($envelope->toArray(), JSON_THROW_ON_ERROR);
    $payload = $builder->toPayload($body, ['X-Trace' => ['a', 'b']], 'job-9');

    expect($payload)->toBeInstanceOf(MultiHeaderPayload::class);
    $wire = $payload->render();
    expect($wire)->toContain("X-Trace: a\r\n")
        ->and($wire)->toContain("X-Trace: b\r\n")
        ->and($wire)->toContain("Nats-Idempotency-Key: job-9\r\n")
        ->and($wire)->toContain('"idempotency_key":"job-9"');
});
