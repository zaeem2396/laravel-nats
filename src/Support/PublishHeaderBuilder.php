<?php

declare(strict_types=1);

namespace LaravelNats\Support;

use Illuminate\Contracts\Config\Repository;
use LaravelNats\Exceptions\InvalidNatsHeaderException;
use LaravelNats\Message\MultiHeaderPayload;

/**
 * Shared pipeline: normalize → validate → merge correlation / trace / idempotency → Payload.
 */
final class PublishHeaderBuilder
{
    public function __construct(
        private readonly Repository $config,
    ) {
    }

    /**
     * @param array<string, mixed> $headers Scalars or list<string> per key
     *
     * @return array<string, list<string>>
     *
     * @throws InvalidNatsHeaderException
     */
    public function buildNamedValues(array $headers, ?string $idempotencyKey = null): array
    {
        $userNamed = PublishHeaderNormalizer::toNamedValues($headers);
        NatsHeaderValidator::assertNamedValues($userNamed);

        $flat = [];
        foreach ($userNamed as $key => $values) {
            $flat[$key] = $values[0] ?? '';
        }

        $flat = CorrelationHeaders::mergeForPublish($this->config, $flat);
        $flat = TraceContextHeaders::mergeForPublish($this->config, $flat);
        $flat = IdempotencyHeaders::mergeForPublish($this->config, $flat, $idempotencyKey);
        $merged = PublishHeaderNormalizer::toNamedValues($flat);

        foreach ($userNamed as $key => $values) {
            if (count($values) > 1) {
                $merged[$key] = $values;
            }
        }

        NatsHeaderValidator::assertNamedValues($merged);

        return $merged;
    }

    /**
     * Build a wire payload that emits HPUB when headers are present.
     *
     * @param array<string, mixed> $headers
     *
     * @throws InvalidNatsHeaderException
     */
    public function toPayload(string $body, array $headers = [], ?string $idempotencyKey = null): MultiHeaderPayload|\Basis\Nats\Message\Payload
    {
        $named = $this->buildNamedValues($headers, $idempotencyKey);

        if ($named === []) {
            return new \Basis\Nats\Message\Payload($body);
        }

        return new MultiHeaderPayload($body, $named);
    }
}
