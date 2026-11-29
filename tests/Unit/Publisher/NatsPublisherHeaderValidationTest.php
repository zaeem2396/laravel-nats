<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use LaravelNats\Connection\ConnectionManager;
use LaravelNats\Exceptions\InvalidNatsHeaderException;
use LaravelNats\Observability\NullNatsMetrics;
use LaravelNats\Publisher\NatsPublisher;
use LaravelNats\Security\SubjectAclChecker;

it('rejects invalid publish headers before connecting', function (): void {
    $config = new Repository([
        'nats_basis' => [
            'default' => 'default',
            'envelope_version' => 'v1',
            'correlation' => ['inject_on_publish' => false],
            'trace_context' => ['inject_on_publish' => false],
            'idempotency' => ['header_name' => 'Nats-Idempotency-Key'],
            'observability' => ['metrics_enabled' => false],
            'acl' => ['enabled' => false],
            'connections' => [
                'default' => ['host' => '127.0.0.1', 'port' => 4222],
            ],
        ],
    ]);

    $publisher = new NatsPublisher(
        new ConnectionManager($config),
        $config,
        new NullNatsMetrics,
        new SubjectAclChecker($config),
    );

    expect(fn () => $publisher->publish('orders.created', ['id' => 1], [
        'Bad Name' => 'x',
    ]))->toThrow(InvalidNatsHeaderException::class);
});
