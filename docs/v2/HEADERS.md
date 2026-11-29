# Message headers (HPUB)

From **1.7.0**, laravel-nats treats NATS message headers as a first-class publish and consume concern across core publish, JetStream publish, and request/reply.

## Publishing

```php
use LaravelNats\Support\NatsHeaderBag;
use LaravelNats\Laravel\Facades\NatsV2;

$headers = NatsHeaderBag::make()
    ->withRequestId('req-123')
    ->with('X-Tenant', 'acme')
    ->withMany('X-Trace', ['a', 'b']) // ADR-4 multi-value lines
    ->toArray();

NatsV2::publish('orders.created', ['order_id' => 1], $headers);
```

- Scalars become a single HPUB line; `list<string>` repeats the header name (ADR-4).
- Correlation, W3C trace context, and idempotency keys can be merged automatically from config — see [CORRELATION.md](CORRELATION.md), [TRACE_CONTEXT.md](TRACE_CONTEXT.md), and [IDEMPOTENCY.md](IDEMPOTENCY.md).
- Invalid names/values throw `LaravelNats\Exceptions\InvalidNatsHeaderException` **before** a connection is opened.

### JetStream

```php
NatsV2::jetStreamPublish('ORDERS', 'orders.created', ['order_id' => 1], true, true, [
    'X-Tenant' => 'acme',
]);
```

Headers use the same pipeline as `NatsV2::publish` (validation + optional correlation / trace / idempotency).

### Request / reply

```php
$reply = NatsV2::request('svc.ping', ['n' => 1], 2.0, null, [
    'X-Request-Id' => 'rid-9',
]);
```

## Consuming

`InboundMessage` exposes:

| Method | Role |
|--------|------|
| `header($name)` | First value (case-insensitive) |
| `hasHeader($name)` | Presence check |
| `headerValues($name)` | All values (basis inbound payloads are usually single-valued) |
| `allHeaders()` | Raw map |
| `requestId()` / `correlationId()` / `idempotencyKey()` / `traceParent()` / `traceState()` | Convenience readers |

## Validation rules

| Rule | Detail |
|------|--------|
| Name | Non-empty; no CR, LF, colon, or whitespace |
| Value | No CR or LF (use repeated header lines for multiple values) |

Helpers: `NatsHeaderValidator`, `PublishHeaderBuilder`, `PublishHeaderNormalizer`, `NatsHeaderBag::toNamedValues()`.

## See also

- [CLIENT_FEATURES.md](CLIENT_FEATURES.md) · [JETSTREAM.md](JETSTREAM.md) · [GUIDE.md](GUIDE.md) · [examples/15-trace-context.md](examples/15-trace-context.md)
