# Laravel NATS

[![Tests](https://github.com/zaeem2396/laravel-nats/actions/workflows/tests.yml/badge.svg)](https://github.com/zaeem2396/laravel-nats/actions/workflows/tests.yml)
[![Static Analysis](https://github.com/zaeem2396/laravel-nats/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/zaeem2396/laravel-nats/actions/workflows/static-analysis.yml)
[![Code Style](https://github.com/zaeem2396/laravel-nats/actions/workflows/code-style.yml/badge.svg)](https://github.com/zaeem2396/laravel-nats/actions/workflows/code-style.yml)
[![Pint](https://github.com/zaeem2396/laravel-nats/actions/workflows/pint.yml/badge.svg)](https://github.com/zaeem2396/laravel-nats/actions/workflows/pint.yml)

Laravel wrapper for NATS with two tracks and an index-first docs experience:

- **Recommended:** `NatsV2` on [`basis-company/nats`](https://github.com/basis-company/nats.php)
- **Supported legacy track:** `Nats` facade + legacy queue/JetStream APIs

## Quick Navigation

- [What to use](#what-to-use)
- [Install](#install)
- [Docker setup (local NATS)](#docker-setup-local-nats)
- [5-minute quickstart (natsv2)](#5-minute-quickstart-natsv2)
- [Documentation index](#documentation-index)
- [Queue usage](#queue-usage)
- [Legacy command references](#legacy-command-references)
- [Security and production checks](#security-and-production-checks)
- [Testing and quality checks](#testing-and-quality-checks)
- [Troubleshooting](#troubleshooting)
- [Contributing](#contributing)

## What To Use

### NatsV2 (recommended)

Use `NatsV2` for new code:

- `NatsV2::publish` / `NatsV2::subscribe`
- basis-client JetStream helpers
- `nats_basis` queue driver
- optional idempotency, observability, and security controls

### Legacy (still supported)

Use legacy `Nats` APIs only when you must keep existing workloads unchanged. Migration guide: [`docs/v2/MIGRATION.md`](docs/v2/MIGRATION.md).

## Install

Requirements:

- PHP 8.2+
- Laravel 10.x / 11.x / 12.x / 13.x
- NATS Server 2.x

Laravel 13 applications require PHP 8.3+; the package minimum remains PHP 8.2 for Laravel 10-12.

```bash
composer require zaeem2396/laravel-nats
php artisan vendor:publish --tag=nats-config
```

The service provider and the `Nats` / `NatsV2` facades are auto-discovered; no manual registration is needed (including the Laravel 11+ `bootstrap/providers.php` skeleton).

### Compatibility

| Laravel | PHP | Testbench (dev) | CI coverage |
|---------|-----|-----------------|-------------|
| 10.x | 8.2 – 8.4 | 8.x | PHP 8.2, 8.4 |
| 11.x | 8.2 – 8.5 | 9.x | PHP 8.2, 8.3, 8.4, 8.5 |
| 12.x | 8.2 – 8.5 | 10.x | PHP 8.2, 8.3, 8.4, 8.5, plus a `--prefer-lowest` run (12.0.x) |
| 13.x | 8.3 – 8.5 | 11.x | PHP 8.3, 8.4, 8.5 |

Every CI job runs the unit, feature, and integration suites against real NATS servers. `tests/Feature/LaravelFrameworkCompatibilityTest.php` covers framework-facing behaviour: bus dispatch onto `nats_basis`, job payload shape, `NatsJob` firing, Artisan command registration, the publish tag, and facades.

Version map:

- **1.3.0+**: `NatsV2` publish/subscribe foundation
- **1.4.0+**: basis JetStream + `nats_basis` queue + idempotency + observability
- **1.5.0+**: config validation, TLS production guard, optional ACL
- **1.5.1**: documentation refresh (navigation + cross-links)
- **1.5.2**: README/docs index layout; Docker local NATS section; [`docs/INDEX.md`](docs/INDEX.md)
- **1.6.0+**: v2.7 header helpers, optional W3C trace context, subject-prefix connection selection, outbox recipe; Laravel 13 supported in package dev constraints; CI tests PHP 8.5 on Laravel 11–13
- **1.6.1**: expanded Pest coverage, Pint CI workflow, `composer ci` script; no public API changes
- **1.6.2**: connection reconnect helpers and transport cleanup for legacy and basis clients
- **1.6.3**: documentation improvements and expanded [`docs/v2/examples`](docs/v2/examples/README.md)
- **1.6.4**: PHPStan level 9 (max) and mixed-type static analysis fixes
- **1.6.5**: Laravel 12 compatibility verification; service provider no longer deferred (fixes `nats_basis` dispatch from HTTP requests); `max_in_flight` and delayed `release()` fixes
- **1.7.0** *(upcoming)*: Message headers (HPUB) — validation, JetStream headers, `request()` headers, inbound accessors ([`docs/v2/HEADERS.md`](docs/v2/HEADERS.md))

Roadmap: [`docs/ROADMAP.md`](docs/ROADMAP.md) · Changelog: [`CHANGELOG.md`](CHANGELOG.md)

## Docker Setup (Local NATS)

### Start NATS with project compose file

```bash
docker compose up -d
```

This starts a local NATS server using the repository's `docker-compose.yml`.

### Verify container is running

```bash
docker compose ps
```

### Match your `.env` to local Docker defaults

```env
NATS_HOST=127.0.0.1
NATS_PORT=4222
```

### Stop services when done

```bash
docker compose down
```

## 5-Minute Quickstart (NatsV2)

### 1) Configure env

```env
NATS_HOST=127.0.0.1
NATS_PORT=4222
NATS_USER=
NATS_PASS=
NATS_TOKEN=
NATS_BASIS_VALIDATE_CONFIG=false
NATS_TLS_REQUIRE_IN_PRODUCTION=false
```

### 2) Publish

```php
use LaravelNats\Laravel\Facades\NatsV2;

NatsV2::publish('orders.created', ['order_id' => 123], ['X-Request-Id' => 'req-1']);
```

### 3) Subscribe

```php
use LaravelNats\Laravel\Facades\NatsV2;
use LaravelNats\Subscriber\InboundMessage;

NatsV2::subscribe('orders.created', function (InboundMessage $message): void {
    $payload = $message->envelopePayload();
    logger()->info('Order received', (array) $payload);
});

while (true) {
    NatsV2::process(null, 1.0);
}
```

## Documentation Index

Prefer this canonical map for quick navigation: [`docs/INDEX.md`](docs/INDEX.md).

### By use case

| If you want to... | Go here |
|---|---|
| Publish/subscribe on v2 quickly | [`docs/v2/GUIDE.md`](docs/v2/GUIDE.md) |
| Build long-running consumers | [`docs/v2/SUBSCRIBER.md`](docs/v2/SUBSCRIBER.md) |
| Run queue workers on basis client | [`docs/v2/QUEUE.md`](docs/v2/QUEUE.md) |
| Work with JetStream streams/consumers | [`docs/v2/JETSTREAM.md`](docs/v2/JETSTREAM.md) |
| Propagate trace headers or route by subject | [`docs/v2/TRACE_CONTEXT.md`](docs/v2/TRACE_CONTEXT.md), [`docs/v2/CONNECTION_SELECTION.md`](docs/v2/CONNECTION_SELECTION.md) |
| Add a transactional outbox around publishes | [`docs/v2/OUTBOX.md`](docs/v2/OUTBOX.md) |
| Harden config and subject access | [`docs/v2/SECURITY.md`](docs/v2/SECURITY.md) |
| Move from legacy APIs to v2 | [`docs/v2/MIGRATION.md`](docs/v2/MIGRATION.md) |

### Start here

- [`docs/v2/README.md`](docs/v2/README.md)
- [`docs/v2/GUIDE.md`](docs/v2/GUIDE.md)
- [`docs/v2/FAQ.md`](docs/v2/FAQ.md)

### Core feature guides

- Subscriber: [`docs/v2/SUBSCRIBER.md`](docs/v2/SUBSCRIBER.md)
- JetStream (v2): [`docs/v2/JETSTREAM.md`](docs/v2/JETSTREAM.md)
- Queue (`nats_basis`): [`docs/v2/QUEUE.md`](docs/v2/QUEUE.md)
- Trace context: [`docs/v2/TRACE_CONTEXT.md`](docs/v2/TRACE_CONTEXT.md)
- Connection selection: [`docs/v2/CONNECTION_SELECTION.md`](docs/v2/CONNECTION_SELECTION.md)
- Outbox recipe: [`docs/v2/OUTBOX.md`](docs/v2/OUTBOX.md)
- Migration: [`docs/v2/MIGRATION.md`](docs/v2/MIGRATION.md)

### Production and operations

- Security + ACL: [`docs/v2/SECURITY.md`](docs/v2/SECURITY.md)
- Observability: [`docs/v2/OBSERVABILITY.md`](docs/v2/OBSERVABILITY.md)
- Correlation headers: [`docs/v2/CORRELATION.md`](docs/v2/CORRELATION.md)
- Idempotency: [`docs/v2/IDEMPOTENCY.md`](docs/v2/IDEMPOTENCY.md)
- Client protocol features: [`docs/v2/CLIENT_FEATURES.md`](docs/v2/CLIENT_FEATURES.md)

### Examples

- Example index: [`docs/v2/examples/README.md`](docs/v2/examples/README.md)

## Queue Usage

Two queue drivers are available:

- **`nats`**: legacy driver on `LaravelNats\Core\Client`
- **`nats_basis`**: recommended driver on `Basis\Nats\Client`

Use with Laravel worker:

```bash
php artisan queue:work nats_basis --queue=default --tries=3
```

Queue guide: [`docs/v2/QUEUE.md`](docs/v2/QUEUE.md)

## Legacy Command References

For teams still using legacy stack workflows:

- Queue and consumer runtime references: check [`docs/v2/QUEUE.md`](docs/v2/QUEUE.md) and [`docs/v2/MIGRATION.md`](docs/v2/MIGRATION.md) for current behavior and migration-safe usage.
- Legacy JetStream stream/consumer workflows remain available while migration is in progress.
- Plan migration paths with [`docs/v2/MIGRATION.md`](docs/v2/MIGRATION.md) and track releases via [`docs/ROADMAP.md`](docs/ROADMAP.md).

## Security And Production Checks

For hardened environments (1.5.0+):

- optional boot validation: `NATS_BASIS_VALIDATE_CONFIG=true`
- optional TLS requirement in production: `NATS_TLS_REQUIRE_IN_PRODUCTION=true`
- optional publish/subscribe ACL: `NATS_ACL_*`
- explicit validator command: `php artisan nats:v2:config:validate`

Full details: [`docs/v2/SECURITY.md`](docs/v2/SECURITY.md)

## Testing And Quality Checks

```bash
# Optional local NATS (integration tests)
docker compose up -d

# Full local CI gate (Pest + PHPStan level 9 + Pint + PHP-CS-Fixer)
composer ci

# Individual checks
composer test
composer analyse
composer pint:check
composer format:check
composer test:coverage   # optional; requires PCOV or Xdebug
```

For release prep, run `composer ci` and ensure `CHANGELOG.md` reflects the release scope.

## Troubleshooting

### Connection refused

Start NATS locally:

```bash
docker compose up -d
```

### Authorization violation

Verify `.env` credentials and server auth mode (`NATS_USER`/`NATS_PASS` vs `NATS_TOKEN`).

### Production TLS/config errors

If you get `NatsConfigurationException`, validate your `nats_basis` connection rows:

```bash
php artisan nats:v2:config:validate
```

Then confirm TLS values in [`docs/v2/SECURITY.md`](docs/v2/SECURITY.md).

## API Stability

Public Laravel-facing APIs are stable under semver. Internal implementation classes (especially under core internals) may evolve.

See release notes: [`CHANGELOG.md`](CHANGELOG.md)

## Contributing

Before opening a PR, run:

```bash
composer ci
```

## License

MIT. See [`LICENSE`](LICENSE).
