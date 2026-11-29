# Laravel NATS v2 - Developer guide

The v2 stack is a **Laravel wrapper** around [basis-company/nats](https://packagist.org/packages/basis-company/nats): configuration, facades, and a JSON envelope are provided here; the wire protocol is handled by that client.

**Legacy:** `Nats` + `Core\Client`. **v2:** `NatsV2` + `ConnectionManager` + `Basis\Nats\Client`.

## Contents

1. Config
2. Publish
3. Container
4. Connections
5. Headers & errors
6. Ops
7. Dual stack
8. Testing
9. Migration strategy
10. Subscribe (NatsV2)
11. JetStream (NatsV2)
12. Idempotency — [IDEMPOTENCY.md](IDEMPOTENCY.md)
13. Observability — [OBSERVABILITY.md](OBSERVABILITY.md) (package 1.4.0+)
14. Security & ACL — [SECURITY.md](SECURITY.md) (package 1.5.0+)
15. Client features — [CLIENT_FEATURES.md](CLIENT_FEATURES.md) (cluster seeds, `request()`, multi-value headers, drain helper)
16. Advanced features — [TRACE_CONTEXT.md](TRACE_CONTEXT.md), [CONNECTION_SELECTION.md](CONNECTION_SELECTION.md), [OUTBOX.md](OUTBOX.md) (package 1.6.0+)
17. Examples — [examples/README.md](examples/README.md)

## Config

`php artisan vendor:publish --tag=nats-config` writes `nats_basis.php`; defaults are merged from the package.

| `NATS_HOST` / `NATS_PORT` | TCP endpoint |
| `NATS_USER` / `NATS_PASS` | User auth |
| `NATS_TOKEN` | Token |
| `NATS_ENVELOPE_VERSION` | Envelope `version` field |
| `NATS_BASIS_LOGGING` | When `true`, pass Laravel’s log channel to `Basis\Nats\Client` (wire-level traces from the dependency) |
| `NATS_BASIS_LOG_CHANNEL` | Laravel channel name (default `stack`) when logging is enabled |
| `NATS_V2_JS_PULL_BATCH` / `NATS_V2_JS_PULL_EXPIRES` | Defaults for `NatsV2::jetStreamPull()` (see [JETSTREAM.md](JETSTREAM.md)) |
| `NATS_OBSERVABILITY_METRICS` / `NATS_OBSERVABILITY_PUBLISH_LATENCY_MS` | Optional publish counters and latency histogram via `NatsMetricsContract` ([OBSERVABILITY.md](OBSERVABILITY.md)) |
| `NATS_REDACT_KEY_SUBSTRINGS` | Comma-separated key substrings redacted when logging envelope `data` |
| `NATS_BASIS_VALIDATE_CONFIG` | When `true`, validate `nats_basis.connections` on app boot ([SECURITY.md](SECURITY.md)) |
| `NATS_TLS_REQUIRE_IN_PRODUCTION` | When `true`, require TLS material (or `tlsHandshakeFirst`) for each connection in `production` ([SECURITY.md](SECURITY.md)) |
| `NATS_ACL_ENABLED` | Optional publish/subscribe subject allowlists ([SECURITY.md](SECURITY.md)) |
| `NATS_ACL_PUBLISH_PREFIXES` / `NATS_ACL_SUBSCRIBE_PREFIXES` | Comma-separated prefix rules when ACL is enabled |
| `NATS_TRACE_CONTEXT_INJECT` | Copy valid W3C trace headers from the current HTTP request ([TRACE_CONTEXT.md](TRACE_CONTEXT.md)) |
| `NATS_CONNECTION_SUBJECT_PREFIXES` | Subject-prefix to connection map, e.g. `orders.:orders` ([CONNECTION_SELECTION.md](CONNECTION_SELECTION.md)) |
| `NATS_OUTBOX_BATCH_SIZE` / `NATS_OUTBOX_STOP_ON_FAILURE` | Defaults for `NatsV2::dispatchOutbox()` ([OUTBOX.md](OUTBOX.md)) |

TLS file paths: `NATS_TLS_KEY`, `NATS_TLS_CERT`, `NATS_TLS_CA`.

## Publish

`NatsV2::publish(subject, payload, headers, connection)`.

Envelope JSON: `id` (uuid), `type` (subject), `version`, `data` (payload), optional root **`idempotency_key`** when you pass **`idempotency_key`** in the payload (stripped from `data`, mirrored as HPUB **`Nats-Idempotency-Key`** by default). See [IDEMPOTENCY.md](IDEMPOTENCY.md).

```php
NatsV2::publish('a.b', ['k' => 1]);
```

## Container

`ConnectionManager`, `NatsPublisher`, `nats.v2` gateway registered in `NatsServiceProvider`.

## Connections

Configure `nats_basis.connections.{name}`.

`NatsV2::disconnect` / `disconnectAll` clear cached clients. From **1.6.2+**, `NatsV2::reconnect()` drops and recreates the basis client; legacy `Nats::reconnect()` and `Client::reconnect()` do the same for the wire-stack client. Snippet: [examples/11-reconnect.md](examples/11-reconnect.md).

Automatic reconnect inside **basis-company/nats** (when `reconnect` is true on the connection) is separate from this package’s manual cache eviction helpers.

## Headers

String values or `list<string>` for multi-value lines; sent as HPUB when non-empty. From **1.7.0**, the same headers work on **`publish`**, **`jetStreamPublish`**, and **`request`**, with protocol validation — [HEADERS.md](HEADERS.md). **Request-ID / correlation:** [CORRELATION.md](CORRELATION.md). **Trace context:** [TRACE_CONTEXT.md](TRACE_CONTEXT.md). Use `NatsHeaderBag` for fluent header construction.

## Errors

`PublishException` wraps publish/JSON failures.

## Ops

Tune `timeout`, protect secrets, and use process managers for workers. From **1.5.0+**, optionally enable **`NATS_BASIS_VALIDATE_CONFIG`** for boot-time checks and run **`php artisan nats:v2:config:validate`** in CI; see [SECURITY.md](SECURITY.md). Release history and themes: [ROADMAP.md](../ROADMAP.md), [CHANGELOG.md](../../CHANGELOG.md).

## Dual stack

Legacy publish = raw JSON body; v2 = envelope. Migrate per subject.

## Migration strategy

Legacy **`Nats`** / **`NatsManager`** / **`Core\Client`** are **soft-deprecated** for new work as of **1.3.0**; **`NatsV2`** is the supported path for new **publish** and **subscribe** code on the basis client. **JetStream** on the basis client, the **`nats_basis`** queue driver, idempotency, and observability ship together from **1.4.0+** ([JETSTREAM.md](JETSTREAM.md), [QUEUE.md](QUEUE.md), [IDEMPOTENCY.md](IDEMPOTENCY.md), [OBSERVABILITY.md](OBSERVABILITY.md)); **1.5.0+** adds validation, TLS production guard, and optional ACL ([SECURITY.md](SECURITY.md)); **1.6.0+** adds optional W3C trace context, subject-prefix connection selection, and the outbox dispatcher recipe ([TRACE_CONTEXT.md](TRACE_CONTEXT.md), [CONNECTION_SELECTION.md](CONNECTION_SELECTION.md), [OUTBOX.md](OUTBOX.md)); the legacy **`Nats::jetstream()`** and **`nats`** queue driver remain supported. **No silent removals** in upcoming minor releases.

**Full policy, config mapping (`nats.php` ↔ `nats_basis.php`), facade table, and per-minor testing checklist:** [MIGRATION.md](MIGRATION.md).

## Testing

Unit tests for envelope and provider; CI uses Docker NATS.

## Subscribe (NatsV2)

`NatsV2::subscribe($subject, callable(InboundMessage): void, $queueGroup = null, $connection = null)` wraps `Basis\Nats\Client` subscribe / subscribeQueue. You must call `NatsV2::process($connection, $timeout)` in a loop (or use `php artisan nats:v2:listen`). Full reference: [SUBSCRIBER.md](SUBSCRIBER.md).

## JetStream (NatsV2)

From **package 1.4.0+**, use **`NatsV2::jetstream()`** for **`Basis\Nats\Api`**, **`jetStreamPublish`**, **`jetStreamPull`**, presets, and **`nats:v2:jetstream:*`** commands. Full reference: [JETSTREAM.md](JETSTREAM.md).

## Examples

Copy-paste oriented snippets (subscribe, queue, ACL, reconnect, outbox, trace, request/reply, idempotency): [examples/README.md](examples/README.md).

## See also

[Migration](MIGRATION.md) · [Subscriber](SUBSCRIBER.md) · [JetStream](JETSTREAM.md) · [Queue](QUEUE.md) · [Security](SECURITY.md) · [FAQ](FAQ.md) · [Examples](examples/README.md)

### Security

Do not place secrets inside `data`; redact logs.

*Migration:* [MIGRATION.md](MIGRATION.md)
