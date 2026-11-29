<?php

declare(strict_types=1);

namespace LaravelNats\Laravel;

use Basis\Nats\Client;
use Basis\Nats\Message\Msg;
use Basis\Nats\Message\Payload;
use Basis\Nats\Stream\Stream;
use Illuminate\Contracts\Config\Repository;
use InvalidArgumentException;
use JsonException;
use LaravelNats\Connection\ConnectionManager;
use LaravelNats\Connection\ConnectionSelector;
use LaravelNats\Exceptions\NatsNoRespondersException;
use LaravelNats\Exceptions\NatsRequestTimeoutException;
use LaravelNats\JetStream\BasisJetStreamManager;
use LaravelNats\JetStream\BasisJetStreamPublisher;
use LaravelNats\JetStream\BasisStreamProvisioner;
use LaravelNats\JetStream\PullConsumerBatch;
use LaravelNats\Laravel\Internal\BasisRequestState;
use LaravelNats\Outbox\Contracts\NatsOutboxStoreContract;
use LaravelNats\Outbox\NatsOutboxDispatcher;
use LaravelNats\Outbox\NatsOutboxDispatchResult;
use LaravelNats\Publisher\Contracts\NatsPublisherContract;
use LaravelNats\Subscriber\Contracts\NatsSubscriberContract;
use LaravelNats\Subscriber\InboundMessage;
use LaravelNats\Support\MixedTypes;
use LaravelNats\Support\PublishHeaderBuilder;
use LaravelNats\Support\PublishHeaderNormalizer;

/**
 * Facade root for the v2 NATS stack (basis-company/nats envelope publisher + subscriber).
 *
 * @see \LaravelNats\Laravel\Facades\NatsV2
 */
final class NatsV2Gateway
{
    public function __construct(
        private readonly ConnectionManager $connections,
        private readonly NatsPublisherContract $publisher,
        private readonly NatsSubscriberContract $subscriber,
        private readonly BasisJetStreamPublisher $jetStreamPublisher,
        private readonly PullConsumerBatch $pullConsumerBatch,
        private readonly BasisStreamProvisioner $streamProvisioner,
        private readonly Repository $config,
        private readonly ConnectionSelector $connectionSelector,
        private readonly NatsOutboxDispatcher $outboxDispatcher,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $headers Scalars become single HPUB header lines; list<string> repeats a name (ADR-4 multi-value)
     */
    public function publish(string $subject, array $payload, array $headers = [], ?string $connection = null): void
    {
        $this->publisher->publish(
            $subject,
            $payload,
            PublishHeaderNormalizer::toNamedValues($headers),
            $this->selectConnection($subject, $connection),
        );
    }

    /**
     * Synchronous request/reply using the basis client.
     *
     * Wraps {@see Client::request(string $name, mixed $payload, callable $handler)} (third argument is the reply
     * callback, not a timeout). The basis client runs an initial {@see Client::process()} using the configured
     * connection timeout; this gateway then polls {@see Client::process()} until the callback fires or
     * $timeoutSeconds is exceeded.
     *
     * When the server returns header Status-Code 503 (no responders), {@see NatsNoRespondersException} is thrown.
     * Enable no-responder headers on the server/account where applicable.
     *
     * @param array<string, mixed> $headers Optional HPUB headers on the request (scalars or list<string> per key)
     *
     * @throws NatsNoRespondersException
     * @throws NatsRequestTimeoutException
     * @throws \LaravelNats\Exceptions\InvalidNatsHeaderException
     */
    public function request(
        string $subject,
        mixed $payload,
        float $timeoutSeconds = 5.0,
        ?string $connection = null,
        array $headers = [],
    ): Payload {
        $state = new BasisRequestState();

        if ($headers !== []) {
            if ($payload instanceof Payload) {
                $body = $payload->body;
            } elseif (is_string($payload)) {
                $body = $payload;
            } elseif (is_array($payload)) {
                try {
                    $body = json_encode($payload, JSON_THROW_ON_ERROR);
                } catch (JsonException $e) {
                    throw new InvalidArgumentException('Failed to encode request payload as JSON: ' . $e->getMessage(), 0, $e);
                }
            } else {
                $body = MixedTypes::string($payload);
            }
            $payload = (new PublishHeaderBuilder($this->config))->toPayload($body, $headers);
        }

        $client = $this->connections->connection($this->selectConnection($subject, $connection));
        $client->request($subject, $payload, function (Payload $replyPayload, ?string $replyTo) use ($subject, $state): void {
            $code = $replyPayload->getHeader('Status-Code');
            if ($code === '503') {
                $state->error = new NatsNoRespondersException($subject);
            } else {
                $state->payload = $replyPayload;
            }
            $state->done = true;
        });

        $deadline = microtime(true) + max(0.001, $timeoutSeconds);
        while (! $state->done && microtime(true) < $deadline) {
            $client->process(0.05);
        }

        if ($state->error !== null) {
            throw $state->error;
        }

        if (! $state->done || $state->payload === null) {
            throw new NatsRequestTimeoutException($subject, $timeoutSeconds);
        }

        return $state->payload;
    }

    /**
     * Process inbound messages for a bounded time, then disconnect (graceful shutdown helper; not wire-level DRAIN).
     */
    public function drainConnection(float $maxProcessSeconds = 2.0, ?string $connection = null): void
    {
        $client = $this->connections->connection($connection);
        $until = microtime(true) + max(0.0, $maxProcessSeconds);
        while (microtime(true) < $until) {
            $client->process(0.05);
        }

        $this->disconnect($connection);
    }

    /**
     * @param callable(InboundMessage): void $handler
     */
    public function subscribe(string $subject, callable $handler, ?string $queueGroup = null, ?string $connection = null): string
    {
        return $this->subscriber->subscribe($subject, $handler, $queueGroup, $this->selectConnection($subject, $connection));
    }

    public function unsubscribe(string $subscriptionId): void
    {
        $this->subscriber->unsubscribe($subscriptionId);
    }

    public function unsubscribeAll(?string $connection = null): void
    {
        $this->subscriber->unsubscribeAll($connection);
    }

    public function process(?string $connection = null, int|float|null $timeout = 0): mixed
    {
        return $this->subscriber->process($connection, $timeout);
    }

    public function connection(?string $name = null): Client
    {
        return $this->connections->connection($name);
    }

    public function selectConnection(?string $subject = null, ?string $explicit = null): ?string
    {
        return $this->connectionSelector->select($explicit, $subject);
    }

    public function dispatchOutbox(
        NatsOutboxStoreContract $store,
        ?int $limit = null,
        ?bool $stopOnFailure = null,
    ): NatsOutboxDispatchResult {
        $limit ??= MixedTypes::int($this->config->get('nats_basis.outbox.batch_size', 100), 100);
        $stopOnFailure ??= filter_var($this->config->get('nats_basis.outbox.stop_on_failure', true), FILTER_VALIDATE_BOOL);

        return $this->outboxDispatcher->dispatch($store, $limit, $stopOnFailure);
    }

    public function ping(?string $connection = null): bool
    {
        return $this->connections->connection($connection)->ping();
    }

    public function disconnect(?string $name = null): void
    {
        $this->connections->disconnect($name);
    }

    public function disconnectAll(): void
    {
        $this->connections->disconnectAll();
    }

    /**
     * @throws InvalidArgumentException
     */
    public function reconnect(?string $name = null): Client
    {
        return $this->connections->reconnect($name);
    }

    public function jetstream(?string $connection = null): BasisJetStreamManager
    {
        return new BasisJetStreamManager($this->connections, $connection);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $headers Reserved for future JetStream header support in basis publish path
     */
    public function jetStreamPublish(
        string $stream,
        string $subject,
        array $payload,
        bool $useEnvelope = true,
        bool $waitForAck = true,
        array $headers = [],
        ?string $connection = null,
    ): void {
        $this->jetStreamPublisher->publish(
            $stream,
            $subject,
            $payload,
            $useEnvelope,
            $waitForAck,
            $headers,
            $this->selectConnection($subject, $connection),
        );
    }

    /**
     * @return list<Msg>
     */
    public function jetStreamPull(
        string $stream,
        string $consumer,
        ?int $batch = null,
        ?float $expiresSeconds = null,
        ?string $connection = null,
    ): array {
        $batch ??= MixedTypes::int($this->config->get('nats_basis.jetstream.pull.default_batch', 10), 10);
        $expiresSeconds ??= MixedTypes::float($this->config->get('nats_basis.jetstream.pull.default_expires', 0.5), 0.5);

        return $this->pullConsumerBatch->fetch(
            $stream,
            $consumer,
            $batch,
            $expiresSeconds,
            $connection,
        );
    }

    public function jetStreamProvisionPreset(
        string $presetKey,
        bool $createIfNotExists = true,
        ?string $connection = null,
    ): Stream {
        if ($presetKey === '') {
            throw new InvalidArgumentException('JetStream preset key must be non-empty.');
        }

        return $this->streamProvisioner->provision($presetKey, $createIfNotExists, $connection);
    }
}
