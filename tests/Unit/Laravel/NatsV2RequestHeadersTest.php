<?php

declare(strict_types=1);

use Basis\Nats\Client;
use Basis\Nats\Message\Payload;
use Illuminate\Config\Repository;
use LaravelNats\Connection\ConnectionManager;
use LaravelNats\Connection\ConnectionSelector;
use LaravelNats\Exceptions\InvalidNatsHeaderException;
use LaravelNats\JetStream\BasisJetStreamPublisher;
use LaravelNats\JetStream\BasisStreamProvisioner;
use LaravelNats\JetStream\PullConsumerBatch;
use LaravelNats\Laravel\NatsV2Gateway;
use LaravelNats\Message\MultiHeaderPayload;
use LaravelNats\Outbox\NatsOutboxDispatcher;
use LaravelNats\Publisher\Contracts\NatsPublisherContract;
use LaravelNats\Publisher\NatsPublisher;
use LaravelNats\Security\SubjectAclChecker;
use LaravelNats\Subscriber\Contracts\NatsSubscriberContract;

function makeRequestGateway(Client $client): NatsV2Gateway
{
    $config = new Repository([
        'nats_basis' => [
            'default' => 'default',
            'correlation' => ['inject_on_publish' => false],
            'trace_context' => ['inject_on_publish' => false],
            'idempotency' => ['header_name' => 'Nats-Idempotency-Key'],
            'connection_selection' => ['subject_prefixes' => []],
            'outbox' => ['batch_size' => 100, 'stop_on_failure' => true],
            'observability' => ['metrics_enabled' => false],
            'acl' => ['enabled' => false],
            'jetstream' => ['pull' => ['default_batch' => 10, 'default_expires' => 0.5], 'presets' => []],
            'connections' => [
                'default' => ['host' => '127.0.0.1', 'port' => 4222],
            ],
        ],
    ]);

    $connections = new ConnectionManager($config);
    (new ReflectionProperty(ConnectionManager::class, 'clients'))->setValue($connections, [
        'default' => $client,
    ]);

    $acl = new SubjectAclChecker($config);
    $publisher = Mockery::mock(NatsPublisherContract::class);
    $subscriber = Mockery::mock(NatsSubscriberContract::class);

    return new NatsV2Gateway(
        $connections,
        $publisher,
        $subscriber,
        new BasisJetStreamPublisher($connections, $config, $acl),
        new PullConsumerBatch($connections),
        new BasisStreamProvisioner($connections, $config),
        $config,
        new ConnectionSelector($config),
        new NatsOutboxDispatcher($publisher),
    );
}

it('sends request payloads with HPUB headers', function (): void {
    $captured = null;
    $client = Mockery::mock(Client::class);
    $client->shouldReceive('request')->once()->andReturnUsing(function (string $subject, mixed $payload, callable $handler) use (&$captured, $client) {
        $captured = $payload;
        $handler(new Payload('{"ok":true}'), null);

        return $client;
    });
    $client->shouldReceive('process')->andReturn(null);

    $reply = makeRequestGateway($client)->request('svc.ping', ['n' => 1], 1.0, null, [
        'X-Request-Id' => 'rid-9',
    ]);

    expect($reply->body)->toBe('{"ok":true}')
        ->and($captured)->toBeInstanceOf(MultiHeaderPayload::class)
        ->and($captured->render())->toContain("X-Request-Id: rid-9\r\n");
});

it('rejects invalid request headers before contacting NATS', function (): void {
    $client = Mockery::mock(Client::class);
    $client->shouldReceive('request')->never();

    expect(fn () => makeRequestGateway($client)->request('svc.ping', 'body', 1.0, null, [
        'Bad Name' => 'x',
    ]))->toThrow(InvalidNatsHeaderException::class);
});
