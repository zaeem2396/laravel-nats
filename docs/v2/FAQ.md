# v2 FAQ

**Is this a separate NATS client?** No. v2 is a **Laravel wrapper** on [basis-company/nats](https://packagist.org/packages/basis-company/nats): this package adds config, facades, and the envelope; the dependency owns the protocol.

**NatsV2 subscribe (1.3.0+)?** Use `NatsV2::subscribe` with `InboundMessage` and a `process()` loop, or `php artisan nats:v2:listen`. See [SUBSCRIBER](SUBSCRIBER.md). Legacy `Nats::subscribe` remains available.

**Correlation / Request-ID on messages?** See [CORRELATION.md](CORRELATION.md) (`X-Request-Id`, `Nats-Correlation-Id`, optional publish injection).

**Why @deprecated on `Nats`?** Soft deprecation only: new **publish** code should use `NatsV2`. For **new** subscribe code on the basis stack, prefer `NatsV2::subscribe`. **Queue:** use **`nats_basis`** (1.4.0+, [QUEUE.md](QUEUE.md)) on the basis client, or keep **`nats`** on legacy. **JetStream:** basis helpers from 1.4.0+; legacy `Nats::jetstream()` unchanged. Details in [MIGRATION](MIGRATION.md).

**`nats` vs `nats_basis` queue driver?** **`nats`** uses `LaravelNats\Core\Client`. **`nats_basis`** uses `ConnectionManager` / `Basis\Nats\Client` with the same job JSON for `queue:work`. See [QUEUE.md](QUEUE.md).

**Mix facades?** Yes, per subject or service boundary.

**Is the envelope required?** Only if you use `NatsV2::publish`.

**JetStream on NatsV2?** Yes from **1.4.0+**: `NatsV2::jetstream()`, publish/pull helpers, and `nats:v2:jetstream:*` commands ([JETSTREAM.md](JETSTREAM.md)). Legacy `Nats::jetstream()` remains available.

**Idempotent subscribers?** From **1.4.0+**, add **`idempotency_key`** to the publish payload (or header), enable **`NATS_IDEMPOTENCY_ENABLED`**, register **`IdempotencyInboundMiddleware`**, and use a shared cache store ([IDEMPOTENCY.md](IDEMPOTENCY.md)).

**Metrics, redacted logs, NATS health?** From **1.4.0+**, see [OBSERVABILITY.md](OBSERVABILITY.md) (`NatsMetricsContract`, `nats:ping`, envelope redaction).

**Validate config or enforce subject allowlists?** From **1.5.0+**, see [SECURITY.md](SECURITY.md): optional boot validation (`NATS_BASIS_VALIDATE_CONFIG`), TLS expectations in production (`NATS_TLS_REQUIRE_IN_PRODUCTION`), optional ACL for **`NatsV2`** publish / subscribe / JetStream publish paths, and **`nats:v2:config:validate`**. Subject ACL does **not** wrap the **`nats_basis`** queue driver’s internal publishes.

**Trace context, connection routing, or transactional outbox?** From **1.6.0+**, see [TRACE_CONTEXT.md](TRACE_CONTEXT.md), [CONNECTION_SELECTION.md](CONNECTION_SELECTION.md), and [OUTBOX.md](OUTBOX.md). Snippets: [examples/15-trace-context.md](examples/15-trace-context.md), [examples/14-outbox.md](examples/14-outbox.md).

**How do I reconnect after a dropped session?** From **1.6.2+**, call `NatsV2::reconnect()` (or `Nats::reconnect()` on the legacy stack) to drop the cached client and open a fresh one. This is separate from basis-company/nats automatic reconnect. See [examples/11-reconnect.md](examples/11-reconnect.md) and [GUIDE.md](GUIDE.md).

**Why does `dispatch()` to `nats_basis` fail with `No connector for [nats_basis]` in a web request?** Before **1.6.5**, the service provider was deferred, so outside Artisan the queue connectors were only registered after a NATS service had been resolved. Upgrade to **1.6.5+**, and run `php artisan optimize:clear` if your deploy skips Composer scripts. See [QUEUE.md](QUEUE.md).

**Can JetStream publishes carry NATS headers?** From **1.7.0**, yes — pass `$headers` to `NatsV2::jetStreamPublish` (same rules as `publish`). See [HEADERS.md](HEADERS.md).

**Where are copy-paste examples?** [examples/README.md](examples/README.md) — subscribe, queue, ACL, reconnect, outbox, trace, request/reply, and idempotency.

**Overhead?** One JSON encode and UUID per publish; negligible vs network.

## See also

- [Roadmap](../ROADMAP.md)
- [SECURITY.md](SECURITY.md)
- [Examples](examples/README.md)
- [GUIDE.md](GUIDE.md)

**`tlsHandshakeFirst` vs CA files in production?** The TLS guard accepts **`tlsHandshakeFirst`** when your topology requires TLS before other negotiation, but you should still terminate on trusted infrastructure. Details: [SECURITY.md](SECURITY.md).

