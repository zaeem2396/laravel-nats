<?php

declare(strict_types=1);

namespace LaravelNats\JetStream;

use Illuminate\Contracts\Config\Repository;
use JsonException;
use LaravelNats\Connection\ConnectionManager;
use LaravelNats\Exceptions\InvalidNatsHeaderException;
use LaravelNats\Exceptions\PublishException;
use LaravelNats\Security\Exceptions\SubjectNotAllowedException;
use LaravelNats\Security\SubjectAclChecker;
use LaravelNats\Support\MessageEnvelope;
use LaravelNats\Support\MixedTypes;
use LaravelNats\Support\PublishHeaderBuilder;

/**
 * Publishes to subjects captured by a JetStream stream using basis {@see \Basis\Nats\Stream\Stream}.
 *
 * Headers are sent as NATS HPUB via {@see PublishHeaderBuilder} (same pipeline as core {@see \LaravelNats\Publisher\NatsPublisher}).
 */
final class BasisJetStreamPublisher
{
    public function __construct(
        private readonly ConnectionManager $connections,
        private readonly Repository $config,
        private readonly SubjectAclChecker $subjectAcl,
    ) {
    }

    /**
     * @param array<string, mixed> $payload Application payload (wrapped when {@see $useEnvelope} is true)
     * @param array<string, mixed> $headers Scalars or list<string> per key (ADR-4 multi-value HPUB lines)
     *
     * @throws PublishException
     * @throws InvalidNatsHeaderException
     * @throws SubjectNotAllowedException
     */
    public function publish(
        string $streamName,
        string $subject,
        array $payload,
        bool $useEnvelope = true,
        bool $waitForAck = true,
        array $headers = [],
        ?string $connection = null,
    ): void {
        try {
            $this->subjectAcl->assertPublishAllowed($subject);

            $idempotencyKey = null;
            if ($useEnvelope) {
                $version = MixedTypes::string($this->config->get('nats_basis.envelope_version', 'v1'), 'v1');
                $data = $payload;
                if (array_key_exists('idempotency_key', $data)) {
                    $raw = $data['idempotency_key'];
                    unset($data['idempotency_key']);
                    if (is_string($raw)) {
                        $trimmed = trim($raw);
                        if ($trimmed !== '') {
                            $idempotencyKey = $trimmed;
                        }
                    }
                }

                $envelope = MessageEnvelope::create($subject, $data, $version, $idempotencyKey);
                $body = json_encode($envelope->toArray(), JSON_THROW_ON_ERROR);
            } else {
                $body = json_encode($payload, JSON_THROW_ON_ERROR);
            }

            // Validate / merge headers before opening a JetStream connection.
            $wirePayload = (new PublishHeaderBuilder($this->config))
                ->toPayload($body, $headers, $idempotencyKey);

            $manager = new BasisJetStreamManager($this->connections, $connection);
            $stream = $manager->stream($streamName, $connection);

            if ($waitForAck) {
                $stream->publish($subject, $wirePayload);
            } else {
                $stream->put($subject, $wirePayload);
            }
        } catch (JsonException $e) {
            throw new PublishException(
                sprintf('Failed to publish to JetStream stream "%s": %s', $streamName, $e->getMessage()),
                0,
                $e,
            );
        } catch (\Throwable $e) {
            if ($e instanceof PublishException) {
                throw $e;
            }

            if ($e instanceof SubjectNotAllowedException || $e instanceof InvalidNatsHeaderException) {
                throw $e;
            }

            throw new PublishException(
                sprintf('Failed to publish to JetStream stream "%s": %s', $streamName, $e->getMessage()),
                0,
                $e,
            );
        }
    }
}
