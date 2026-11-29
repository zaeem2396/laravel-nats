# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- (none)

### Changed

- (none)

### Removed

- (none)

### Documentation

- (none)

## [1.7.0] - 2026-11-29

Message headers (HPUB) as a first-class feature across core publish, JetStream, and request/reply.

### Added

- **`InvalidNatsHeaderException`** and **`NatsHeaderValidator`:** reject empty header names and names/values containing CR, LF, colon (names), or whitespace (names) before a connection is opened.
- **`PublishHeaderBuilder`:** shared normalize → validate → merge (correlation / trace / idempotency) → `Payload` / `MultiHeaderPayload` pipeline used by core publish, JetStream, and request.
- **JetStream HPUB headers:** `NatsV2::jetStreamPublish(..., $headers)` now sends headers (previously discarded).
- **`NatsV2::request(..., array $headers = [])`:** optional fifth argument attaches HPUB headers to the request payload.
- **`InboundMessage` accessors:** `header()`, `hasHeader()`, `headerValues()`, `allHeaders()`.
- **`NatsHeaders::getAll()`:** reads multi-value named header maps as well as flat inbound maps.

### Changed

- **`NatsPublisher`** uses `PublishHeaderBuilder` instead of an inline merge path; invalid headers propagate as `InvalidNatsHeaderException` (not wrapped in `PublishException`).
- **Legacy `CommandBuilder::publishWithHeaders`** and **`NatsHeaderBag::toNamedValues()`** run the same validation rules.
- **`NatsV2::publish`** normalizes headers via `PublishHeaderNormalizer` only (validation still happens in the publisher).

### Documentation

- New [`docs/v2/HEADERS.md`](docs/v2/HEADERS.md); updates to GUIDE, FAQ, JETSTREAM, CLIENT_FEATURES, INDEX, and the v2 README.

### Upgrade notes

- Apps that passed invalid header names (spaces, colons, CR/LF) or values with CR/LF will now fail at publish/request time with `InvalidNatsHeaderException`.
- JetStream callers that already passed a `$headers` argument will start emitting HPUB; omit the argument (or pass `[]`) to keep body-only publishes.

## [1.6.5] - 2026-10-13

Laravel 12 compatibility verification. Verified on a fresh `laravel/laravel` 12.x app: HTTP dispatch to `nats_basis` and `queue:work nats_basis` worked, and the full suite (including integration tests against NATS) passed on Laravel 12.70 and at the lowest supported Laravel 12.0.x dependency set.

### Fixed

- **Service provider is no longer deferred.** `NatsServiceProvider` implemented `DeferrableProvider`, so with package discovery its `boot()` only ran once a NATS service was resolved. During HTTP requests, `Queue::connection('nats_basis')` / `dispatch()->onConnection('nats_basis')` failed with `No connector for [nats_basis]` (and likewise `nats`), and `nats_basis.security.validate_on_boot` never ran. Console was unaffected because the console kernel loads every deferred provider.
- **Queue connectors registered when `queue` is already resolved.** If another provider resolved the queue manager before `NatsServiceProvider` booted, `afterResolving('queue')` never fired and the `nats` / `nats_basis` connectors were missing.
- **`nats_basis` `max_in_flight` now applies.** `BasisNatsQueue::pop()` never incremented the in-flight counter, so the cap was never reached and `reservedSize()` always returned `0`.
- **Delayed `release()` no longer corrupts the job.** `NatsJob::release($delay > 0)` (including `releaseWithBackoff()` and job `backoff`) passed the encoded payload to `later()`, which wrapped it as a new string job. The redelivered message could not be resolved by the worker. Release now republishes the original payload with `attempts + 1` via `pushRaw()` on both drivers. The delay is still not enforced by NATS Core.

### Changed

- **`basis-company/nats` minimum raised to `^1.0.3`.** `ConnectionManager` passes `tlsHandshakeFirst` to `Basis\Nats\Configuration`, which only exists from 1.0.3. With 1.0.0–1.0.2, every `nats_basis` connection failed with `Unknown named parameter $tlsHandshakeFirst`. The new `--prefer-lowest` CI job caught this.
- **`composer.json`:** `require` now declares `illuminate/console`, `illuminate/contracts`, `illuminate/queue`, and `illuminate/support` (`^10.0|^11.0|^12.0|^13.0`). Composer now refuses to install the package alongside unsupported Laravel versions. `laravel/framework` replaces these packages, so applications need nothing extra.
- **CI:** added a PHP 8.2 / Laravel 12 `--prefer-lowest` job (Laravel 12.0.x, Testbench 10.0, `basis-company/nats` 1.0.3). The Composer cache key now includes the stability mode, and every workflow now authenticates Composer's GitHub downloads (`COMPOSER_AUTH`) to avoid HTTP 429 rate limits on cold caches.

### Added

- **`tests/Feature/LaravelFrameworkCompatibilityTest.php`:** framework compatibility checks run on every Laravel version in the matrix. They cover bus dispatch onto `nats_basis`, payload shape, `NatsJob::fire()` through `CallQueuedHandler`, `pop()` round-trip, Artisan command registration, the `nats-config` publish tag, and facades.
- Regression tests for the eager provider (loaded through `ProviderRepository` like package discovery), connector registration after early `queue` resolution, in-flight counting, and delayed release payloads.

### Documentation

- **README:** Laravel / PHP / Testbench compatibility matrix, auto-discovery note, and 1.6.5 version map entry.
- **`docs/v2/QUEUE.md`:** in-flight counting and `reservedSize()`, plus release delay / backoff behaviour on NATS Core.

### Upgrade notes

- No API changes. If your app caches the provider manifest outside Composer (for example a deploy that skips `composer install` scripts), run `php artisan optimize:clear` once so `bootstrap/cache/services.php` no longer lists the provider as deferred.
- If you worked around the HTTP dispatch issue by resolving `NatsV2` / `nats` early (or by registering the connectors yourself), you can remove that workaround.

## [1.6.4] - 2026-08-19

### Added

- **`LaravelNats\Support\MixedTypes`:** helpers to narrow mixed config and JSON values (string, int, float, bool, assoc arrays, lists). Integer keys are dropped from `assoc()` so the result is a true `array<string, mixed>`.

### Changed

- **PHPStan:** analysis level raised from 8 to **9** (maximum for PHPStan 1.x); `composer analyse` uses a 512M memory limit; unmatched ignore patterns are reported.
- **Static analysis:** mixed casts and offset access on config/JSON arrays replaced with `MixedTypes` across connection config, JetStream DTOs, queue drivers, publisher, subscriber, and Artisan commands. No public API changes.
- **CI:** Tests workflow runs on push only for `main` / `develop` (PRs still get the full matrix); wait for NATS with bash `/dev/tcp` instead of installing netcat via apt.

### Fixed

- **Security:** malformed `nats_basis` connection ports are rejected instead of silently becoming `4222`; boot fails if the Laravel config binding is not a repository.
- **CI:** GitHub Actions jobs no longer hang on `apt-get update` when waiting for NATS.

### Documentation

- Roadmap, README, and quality docs record PHPStan level 9 for **1.6.4**.

## [1.6.3] - 2026-08-01

### Added

- **Examples:** reconnect, `nats_basis` queue, security/ACL, outbox drain, W3C trace context, request/reply, and idempotency snippets under [`docs/v2/examples/`](docs/v2/examples/).

### Changed

- **Docs navigation:** reorganized [`docs/v2/examples/README.md`](docs/v2/examples/README.md); expanded GUIDE, FAQ, INDEX, and feature-guide see-also links for reconnect and production patterns.

### Documentation

- Documentation improvements and examples for **1.6.3** (no public API changes).

## [1.6.2] - 2026-06-04

### Added

- **`ConnectionManager::reconnect()`** and **`NatsV2Gateway::reconnect()`** to recreate basis clients after a dropped session.
- **`Client::reconnect()`** on the legacy wire-stack client (disconnect + connect, clearing subscriptions).
- **Tests:** reconnect coverage for legacy `Connection`, `ConnectionManager`, Core `Client`, `NatsV2Gateway`, and `NatsManager`.

### Changed

- **CI:** retry Docker Hub pulls when starting NATS in GitHub Actions (`.github/scripts/start-nats-ci.sh`).

### Fixed

- **Legacy `Connection`:** dispose stale sockets before reconnecting after `markDisconnected()`; roll back the transport when the NATS handshake fails.
- **Legacy `Connection::read()`:** update idle activity on successful reads and mark the session disconnected on EOF.

### Removed

- **CI:** GitHub Actions Coverage workflow (use local `composer test:coverage` with PCOV or Xdebug and NATS running).

### Documentation

- Reconnect APIs documented in [`docs/v2/GUIDE.md`](docs/v2/GUIDE.md); README version map, [`docs/ROADMAP.md`](docs/ROADMAP.md), and v2 docs index updated for **1.6.2**.

## [1.6.1] - 2026-06-04

### Added

- **Tests:** broad Pest coverage for public APIs — exceptions, serializers, Core `Client`/`Connection`, publisher ACL and disconnected paths, subscriber middleware, `BasisNatsQueue`, Artisan command registration, Laravel events, idempotency headers, and related support types.
- **CI:** GitHub Actions [Coverage](.github/workflows/coverage.yml) workflow (PCOV + NATS, Clover artifact, 80% minimum) and [Pint](.github/workflows/pint.yml) workflow for the `tests/` tree.
- **Developer tooling:** `laravel/pint` dev dependency; Composer scripts `ci`, `test:coverage`, `pint`, and `pint:check`.

### Changed

- **CI:** test matrix job timeout increased to 15 minutes for full NATS integration runs; PHP-CS-Fixer scoped to `src/`, Laravel Pint to `tests/` to avoid conflicting formatters.
- **Composer:** allow Laravel 10 installs under Composer 2.9 security advisory blocking (`audit.block-insecure`, `COMPOSER_NO_SECURITY_BLOCKING` in CI).
- **Tests:** `TestCase::skipUnlessNatsReachable()` / `skipUnlessPortOpen()` for clean skips when NATS is down; PHPUnit coverage excludes thin Artisan command entrypoints (registration is tested separately).

### Fixed

- **Tests:** stable `NatsPublisher` disconnected-client assertion when NATS is running in CI; Pest 4 risky-test handling for intentional connect-failure cases; non-blocking TCP port checks to avoid PHPUnit warnings under `failOnWarning`.
- **Static analysis:** PHPStan satisfaction for `BasisNatsQueue` / `NatsQueue` `enqueueUsing()` queue name (resolved queue name; no behavior change).

### Documentation

- Added [`docs/ROADMAP.md`](docs/ROADMAP.md); replaced broken `ROADMAP_V2_NATSPHP.md` links across README and v2 guides.
- README: Coverage and Pint badges, **1.6.1** version map entry, `composer ci` testing instructions.

## [1.6.0] - 2026-05-13

### Added

- **NatsV2 v2.7 advanced features:** `NatsHeaderBag` and shared case-insensitive `NatsHeaders` helpers; optional W3C trace context propagation (`NATS_TRACE_CONTEXT_INJECT`) with `InboundMessage::traceParent()` / `traceState()`.
- **NatsV2 connection selection:** subject-prefix routing via `nats_basis.connection_selection.subject_prefixes` / `NATS_CONNECTION_SUBJECT_PREFIXES` and `NatsV2::selectConnection()`.
- **NatsV2 outbox recipe:** storage-agnostic `NatsOutboxMessage`, `NatsOutboxStoreContract`, `NatsOutboxDispatcher`, `NatsV2::dispatchOutbox()`, and `nats_basis.outbox` defaults.

### Changed

- Support Laravel 13 by allowing `laravel/framework` **^13.0**, `orchestra/testbench` **^11.0**, and Pest 4 / Pest Laravel plugin 4 in development constraints; add Laravel 13 CI matrix entries.
- GitHub Actions test matrix runs **PHP 8.5** against Laravel **11**, **12**, and **13**.

### Removed

- (none)

### Documentation

- Added v2.7 guides for trace context, connection selection, and the outbox recipe; updated README, docs index, client features, examples, and roadmap links.

## [1.5.2] - 2026-04-26

### Documentation

- Refactor `README.md` into an index-first quick-access layout with clearer entry points, reduced scroll depth, and explicit doc routing.
- Remove README logo banner and add a dedicated Docker local setup section (`docker compose up -d`, env defaults, verification, and shutdown).
- Add canonical docs map [`docs/INDEX.md`](docs/INDEX.md) and align README navigation to v2 guides, migration, security, and roadmap pages.

## [1.5.1] - 2026-04-12

### Documentation

- Roadmap: mark v2.6 as completed in the summary table and bump the internal doc version (see [docs/ROADMAP.md](docs/ROADMAP.md)).
- Cross-link the v2 documentation index and README to the roadmap and clarify the **1.5.0** ↔ v2.6 mapping ([docs/v2/README.md](docs/v2/README.md)).
- Sweep v2 guides (subscriber, queue, JetStream, FAQ, observability) with consistent "see also" pointers to [docs/v2/SECURITY.md](docs/v2/SECURITY.md) and the roadmap.

## [1.5.0] - 2026-03-31

### Added

- **Security & config hardening (v2.6):** `NatsBasisConfigurationValidator` with optional boot validation (`nats_basis.security.validate_on_boot` / `NATS_BASIS_VALIDATE_CONFIG`); production TLS guard (`nats_basis.security.tls.require_in_production` / `NATS_TLS_REQUIRE_IN_PRODUCTION`); `SubjectAclChecker` and `SubjectPrefixMatcher` with `nats_basis.acl` (`NATS_ACL_ENABLED`, `NATS_ACL_PUBLISH_PREFIXES`, `NATS_ACL_SUBSCRIBE_PREFIXES`) enforced in `NatsPublisher`, `NatsBasisSubscriber`, and `BasisJetStreamPublisher`; `SubjectNotAllowedException`, `NatsConfigurationException`; Artisan `nats:v2:config:validate`. See [docs/v2/SECURITY.md](docs/v2/SECURITY.md).
- **NatsV2:** optional bootstrap failover via `nats_basis.connections.*.servers` / `NATS_BASIS_SERVERS` and `merge_info_connect_urls` / `NATS_MERGE_INFO_CONNECT_URLS` (merging INFO `connect_urls` into the endpoint pool; uses ping when enabled).
- **NatsV2:** `NatsV2::request()` / `NatsV2::drainConnection()` on the gateway; `NatsNoRespondersException` when reply headers contain Status-Code `503`; `NatsRequestTimeoutException` on wait timeout.
- **NatsV2 publish:** multi-value NATS headers via `list<string>` per header name (`MultiHeaderPayload`, `PublishHeaderNormalizer`).
- **Docs:** [docs/v2/CLIENT_FEATURES.md](docs/v2/CLIENT_FEATURES.md).

### Changed

- **NatsV2:** `ConnectionManager` always runs a ping after creating a basis client (including a single endpoint) so unreachable servers fail when the connection is resolved, not only when multiple seeds are configured.
- **Legacy:** configurable CONNECT `echo` via `config/nats.php` (`NATS_ECHO`); HPUB multi-value headers in `CommandBuilder`.

## [1.4.0] - 2026-03-29

First release after **1.3.0** on Packagist: bundles NatsV2 JetStream on the basis client, **`nats_basis`** queue driver, idempotency, and observability (metrics hooks, redaction, **`nats:ping`**).

### Added

- **NatsV2 JetStream (basis-company/nats):** `BasisJetStreamManager`, `BasisJetStreamPublisher`, `PullConsumerBatch`, `BasisStreamProvisioner`; `NatsV2::jetstream()`, `jetStreamPublish()`, `jetStreamPull()`, `jetStreamProvisionPreset()`; `nats_basis.jetstream` config (pull defaults, named presets); Artisan `nats:v2:jetstream:info`, `streams`, `pull`, `provision`. See [docs/v2/JETSTREAM.md](docs/v2/JETSTREAM.md).
- **Request-ID / correlation headers:** `CorrelationHeaders`, optional HTTP-to-publish injection (`nats_basis.correlation`), `InboundMessage::requestId()` / `correlationId()`, optional `CorrelationLogInboundMiddleware`. See [docs/v2/CORRELATION.md](docs/v2/CORRELATION.md).
- **`nats_basis` queue driver:** `BasisNatsConnector`, `BasisNatsQueue` using `ConnectionManager` and `Basis\Nats\Client`; job payload compatible with legacy `nats` for `queue:work`, retries, failed jobs, and DLQ routing via `NatsJob` + `NatsJobQueueBridge::publishRawToSubject()`.
- **Config:** `nats_basis.queue` (`prefix`, `retry_after`, `tries`, `block_for`, optional `max_in_flight`) with `NATS_BASIS_QUEUE_*` env vars; per-process in-flight cap for `BasisNatsQueue` with `NatsJob` lifecycle notifications.
- **Docs:** [docs/v2/QUEUE.md](docs/v2/QUEUE.md); roadmap v2.3 marked completed.
- **Idempotency (v2.4):** optional `idempotency_key` on `NatsV2::publish` / `jetStreamPublish` payloads (lifted to envelope root + `Nats-Idempotency-Key` HPUB header via `IdempotencyHeaders`); `IdempotencyStoreContract`, `CacheIdempotencyStore`; `IdempotencyInboundMiddleware`; `InboundMessage::idempotencyKey()`; `nats_basis.idempotency` config and `NATS_IDEMPOTENCY_*` env vars. See [docs/v2/IDEMPOTENCY.md](docs/v2/IDEMPOTENCY.md).
- **Observability (v2.5):** `NatsMetricsContract`, `NullNatsMetrics`, `InMemoryNatsMetrics`; optional publish metrics from `NatsPublisher` when `nats_basis.observability.metrics_enabled` (`NATS_OBSERVABILITY_METRICS`) and optional `laravel_nats.publish.latency_ms` histogram (`NATS_OBSERVABILITY_PUBLISH_LATENCY_MS`); `EnvelopeDataRedactor`, `CorrelationLogContext`, `RedactedEnvelopeLogInboundMiddleware`; `NatsV2::ping()` and Artisan `nats:ping` (`--connection`, `--json`); `nats_basis.observability` and `NATS_REDACT_KEY_SUBSTRINGS`. See [docs/v2/OBSERVABILITY.md](docs/v2/OBSERVABILITY.md).

### Changed

- **`NatsQueue` / `NatsJob`:** introduce `NatsJobQueueBridge` so DLQ and retries work for both legacy and basis queue implementations.

## [1.3.0] - 2026-03-24

### Added

- **NatsV2 / basis stack** ([basis-company/nats](https://github.com/basis-company/nats.php)): `ConnectionManager`, `NatsPublisher`, envelope `{ id, type, version, data }`, `NatsV2`, `config/nats_basis.php`.
- **Optional PSR-3 logging** for the basis client: `nats_basis.logging` + `NATS_BASIS_LOGGING` / `NATS_BASIS_LOG_CHANNEL` (Laravel log channel).
- **Subscriber stack:** `NatsSubscriberContract`, `NatsBasisSubscriber` wrapping `Basis\Nats\Client::subscribe` / `subscribeQueue`; `InboundMessage` DTO; subject validation; optional inbound middleware pipeline and `NatsInboundMessageReceived` event; `nats_basis.subscriber` config.
- **Artisan** `nats:v2:listen` for long-running console consumers.
- **Docs:** [docs/v2/GUIDE.md](docs/v2/GUIDE.md), [MIGRATION.md](docs/v2/MIGRATION.md), [FAQ.md](docs/v2/FAQ.md), [README](docs/v2/README.md), [SUBSCRIBER.md](docs/v2/SUBSCRIBER.md).

### Changed

- Documentation: migration guide, v2 guide, subscriber docs, and package README aligned with **`NatsV2::subscribe`**; clarified dual-stack deprecation policy and basis config (**`NATS_PASS`**).
- **`composer.json`:** `minimum-stability` is **`stable`** for typical `composer require` installs.
- **`docker-compose.yml`:** header comments reference **`docker compose`** (Compose V2).

### Deprecated

- **Soft deprecation (1.3.0):** `Nats` facade, `NatsManager`, and `LaravelNats\Core\Client` for **new** integrations - use **`NatsV2`** for publish and subscribe on the basis client. Legacy stack remains for request/reply, queue, and JetStream until future parity ([docs/v2/MIGRATION.md](docs/v2/MIGRATION.md)). No removals without notice in upcoming minor releases.

### Removed

- Legacy planning/docs (`ROADMAP.md`, `PROGRESS.md`, `CODE_EXPLANATIONS.md`, `docs/FEATURES.md`).

## [1.1.1] - 2026-02-27

Patch release: Phase 4 Worker & Runtime (nats:work, nats:consume).

### Added

#### Phase 4: Worker & Runtime (Milestone 4.1)
- `nats:work` Artisan command - dedicated NATS queue worker with `--connection`, `--queue`, `--name`, `--pidfile`, `--stop-when-empty`
- PID file support for process managers (Supervisor, systemd); file is removed on shutdown
- Delegates to Laravel's Queue Worker (same job processing as `queue:work nats`) with graceful shutdown and signal handling (SIGTERM, SIGINT, etc.).

#### Phase 4: Worker & Runtime (Milestone 4.2 - Subject-Based Consumer)
- `nats:consume {subject}` Artisan command - subscribe to subject(s) with optional queue group and handler class
- Wildcard subject support (`*` and `>`); multiple subjects via argument and `--subjects=` (comma-separated)
- `--queue=` for queue group (load-balanced consumption); `--handler=` for class implementing `MessageHandlerInterface`. Without `--handler`, messages are printed to console
- `MessageHandlerInterface` - contract for message handlers with `handle(MessageInterface $message): void`; handlers resolved from container (DI)
- Graceful shutdown via SIGTERM/SIGINT when pcntl is available. Unsubscribes before exit.

## [1.1.0] - 2026-02-15

### Added

#### Documentation
- Features overview document (publish, subscribe, queue, JetStream, etc.) - removed in later releases in favor of README and v2 docs
- Feature 2: Subscribe to Subjects - queue groups, unsubscribe, wildcard notes
- Feature 3: Request/Reply Pattern - synchronous request-response, timeout
- Feature 4: Full Laravel Queue Driver - dispatch, retries, backoff, failed jobs, DLQ
- Feature 5: JetStream Support - streams, consumers, acks, StreamConfig
- Feature 6: Delayed Jobs via JetStream - later(), delay(), queue.delayed config
- Feature 7: Multiple Connections - named connections, Nats::connection('name')
- Feature 8: Wildcard Subscriptions - * and > patterns, examples
- Feature 9: Artisan Commands - nats:stream:*, nats:consumer:*, nats:jetstream:status
- Feature 10: Laravel-Native API Design - dispatch, facade, config, queue worker
- README link to features overview (historical)

#### Queue Driver - Delayed Jobs (Phase 2 - Milestone 2.2)
- Delayed jobs support using JetStream: enable via `queue.delayed.enabled` in queue connection or `config/nats.php`
- Config `queue.delayed`: `stream`, `subject_prefix`, `consumer` (with `NATS_QUEUE_DELAYED_*` env vars)
- `DelayStreamBootstrap`: ensures JetStream delay stream and durable consumer exist (idempotent)
- `DelayStreamBootstrap::ensureStreamAndConsumer()` for use with an existing JetStream client
- NatsConnector: when delayed enabled, bootstraps delay stream/consumer and passes JetStream + delayed config to NatsQueue
- NatsQueue: optional `jetStream` and `delayedConfig` constructor params for `later()` (JetStream path)
- README: Delayed Jobs (JetStream) section and documentation update

#### JetStream Support (Phase 3 - Milestone 3.5 Artisan Commands)
- `JetStreamClient::listStreams()` - List streams (paged) via STREAM.LIST API
- Artisan commands: `nats:stream:list`, `nats:stream:info`, `nats:stream:create`, `nats:stream:delete`, `nats:stream:purge`, `nats:stream:update`
- Artisan commands: `nats:consumer:list`, `nats:consumer:info`, `nats:consumer:create`, `nats:consumer:delete`
- Artisan command: `nats:jetstream:status` - JetStream account status and usage (table or `--json`)
- `JetStreamClient::getAccountInfo()` - JetStream account information (memory, storage, streams, consumers, limits) via `$JS.API.INFO`
- Commands support `--connection=` for non-default NATS connection
- README Artisan Commands section and documentation update

#### JetStream Support (Phase 3 - Milestone 3.4 Acknowledgement System)
- `JetStreamConsumedMessage` - Value object for consumed pull messages (ack subject, stream/consumer name, sequences, payload)
- `JetStreamClient::fetchNextMessage()` - Fetch next message from pull consumer (CONSUMER.MSG.NEXT), optional no_wait
- `JetStreamClient::ack()` - Positive acknowledgment (+ACK)
- `JetStreamClient::nak()` - Negative acknowledgment (-NAK), optional delay (nanoseconds)
- `JetStreamClient::term()` - Terminate message (+TERM)
- `JetStreamClient::inProgress()` - Work in progress (+WPI)
- Unit tests for JetStreamConsumedMessage
- Integration tests for pull consumer and ack (AcknowledgementTest)

#### JetStream Support (Phase 3 - Milestone 3.3 Consumer Management)
- `ConsumerConfig` - Value object for consumer configuration (durable name, filter subject, deliver/ack/replay policies, ack_wait, max_deliver, etc.)
- `ConsumerInfo` - Value object for consumer state (stream name, consumer name, config, num_pending, num_ack_pending, num_waiting)
- `JetStreamClient::createConsumer()` - Create durable consumer (CONSUMER.DURABLE.CREATE)
- `JetStreamClient::getConsumerInfo()` - Get consumer information (CONSUMER.INFO)
- `JetStreamClient::deleteConsumer()` - Delete a consumer (CONSUMER.DELETE)
- `JetStreamClient::listConsumers()` - Paged list of consumers (CONSUMER.LIST), returns total, offset, limit, consumers
- Unit tests for ConsumerConfig and ConsumerInfo
- Integration tests for consumer CRUD and listConsumers
- README Consumer Management section and docs

#### JetStream Support (Phase 3 - Milestone 3.1)
- `JetStreamClient` - Core client for interacting with NATS JetStream
- `JetStreamConfig` - Configuration class for JetStream settings (domain, timeout)
- `Client::getJetStream()` - Method to access JetStream client from NATS client
- `NatsManager::jetstream()` - Method to get JetStream client via manager
- `Nats::jetstream()` - Facade method for convenient JetStream access
- JetStream availability detection via `isAvailable()` method
- JetStream API request support with configurable timeout
- Multi-tenant domain support for JetStream
- JetStream configuration section in `config/nats.php`
- Comprehensive unit and integration tests for JetStream connection

### Changed

- **PHP requirements:** Minimum PHP raised from 8.1 to 8.2 (Pest/PHPUnit compatibility). PHP 8.4 added to CI test matrix (Laravel 10, 11, 12).

## [1.0.0] - 2026-01-24

### Added

#### Core Messaging (Phase 1)
- Native NATS client implementation using PHP streams
- Connection management with auto-reconnection support
- Username/password and token-based authentication
- Publish/Subscribe messaging pattern
- Request/Reply pattern with configurable timeout
- Wildcard subscription support (`*` and `>`)
- Queue groups for load balancing
- JSON and PHP serialization options
- Proactive disconnect detection with health checks

#### Laravel Integration
- `NatsServiceProvider` for automatic registration
- `Nats` facade for convenient access
- `NatsManager` for managing multiple connections
- Configuration via `config/nats.php`
- Environment variable support (`NATS_*`)
- Multiple named connections support

#### Queue Driver (Phase 2)
- Full Laravel Queue contract implementation
- `NatsQueue` - Queue backend using NATS subjects
- `NatsJob` - Job wrapper with full lifecycle support
- `NatsConnector` - Queue connection factory
- Job retry with configurable attempts and backoff
- Backoff strategies: fixed, linear, exponential with jitter
- Failed job handling with `failed_jobs` table storage
- Dead Letter Queue (DLQ) support for failed jobs
- Worker compatibility with `queue:work` command
- Support for `--queue`, `--tries`, `--timeout`, `--memory` flags

#### Testing
- Comprehensive test suite with 395+ tests
- Unit tests for all core components
- Integration tests with real NATS server
- Feature tests for Laravel integration
- Worker compatibility tests

### Changed
- N/A (initial release)

### Deprecated
- N/A (initial release)

### Removed
- N/A (initial release)

### Fixed
- N/A (initial release)

### Security
- N/A (initial release)

## Current Limitations

- **Delayed Jobs**: Not supported in NATS Core (requires JetStream, coming in v1.1)
- **Queue Size**: Returns 0 (NATS Core doesn't track queue size)
- **Priority Queues**: Not supported in NATS Core
- **TLS/SSL**: Planned for v1.1

## Upgrade Guide

### From 1.2.0 to 1.3.0

- **NatsV2 (basis client):** Add `config/nats_basis.php` (merged by the service provider; use `php artisan vendor:publish --tag=nats-config` if you publish config). Prefer **`NatsV2::publish`** / **`NatsV2::subscribe`** for new code; see [docs/v2/MIGRATION.md](docs/v2/MIGRATION.md) and [docs/v2/SUBSCRIBER.md](docs/v2/SUBSCRIBER.md).
- **Long-running consumer:** `php artisan nats:v2:listen` (see subscriber docs).
- **Composer:**

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.3"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.3.0 to 1.4.0

- **JetStream on NatsV2:** [docs/v2/JETSTREAM.md](docs/v2/JETSTREAM.md); optional **`nats_basis.jetstream.presets`**. Legacy **`Nats::jetstream()`** is unchanged.
- **Queue on the basis client:** **`nats_basis`** driver — [docs/v2/QUEUE.md](docs/v2/QUEUE.md).
- **Idempotency:** [docs/v2/IDEMPOTENCY.md](docs/v2/IDEMPOTENCY.md).
- **Observability:** metrics hooks, redaction, **`nats:ping`** — [docs/v2/OBSERVABILITY.md](docs/v2/OBSERVABILITY.md).

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.4"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.4.0 to 1.5.0

- **Security & ACL:** optional boot-time config validation, TLS expectations in production, optional subject ACL for v2 publish/subscribe/JetStream publish, and **`php artisan nats:v2:config:validate`** — [docs/v2/SECURITY.md](docs/v2/SECURITY.md).
- **NatsV2:** server list failover / INFO merge, **`request()`** / **`drainConnection()`**, multi-value publish headers; **Legacy:** `NATS_ECHO` and HPUB multi-value headers — [docs/v2/CLIENT_FEATURES.md](docs/v2/CLIENT_FEATURES.md).

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.5"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.6.5 to 1.7.0

- **Headers are now first-class on NatsV2.** `publish`, `jetStreamPublish`, and `request` all accept HPUB headers, with the same merge / validation pipeline.
- **Validation is stricter.** Invalid header names (empty, whitespace, colon, CR/LF) and values with CR/LF now fail fast with `InvalidNatsHeaderException` before any connection is opened.
- **JetStream callers:** if you were already passing the `$headers` argument as a placeholder, those headers now go on the wire. Pass `[]` (or omit the argument) to keep body-only publishes.
- **Inbound accessors:** `InboundMessage` now exposes `header()`, `hasHeader()`, `headerValues()`, and `allHeaders()`.

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.7.0"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.6.4 to 1.6.5

- **No public API changes.** Patch release: Laravel 12 compatibility verification plus service provider and queue fixes.
- **Queue from HTTP requests:** `NatsServiceProvider` is no longer deferred, so `nats` / `nats_basis` queue connections work during web requests. Composer's `post-autoload-dump` clears the provider manifest automatically. If your deploy skips Composer scripts, run `php artisan optimize:clear` once. Remove any workaround that resolved `NatsV2` / `nats` early or registered the connectors manually.
- **`max_in_flight`:** now enforced on `nats_basis`. If you set it, check that the value matches the concurrency you actually want per worker process.
- **Release / backoff:** delayed `release()` and `backoff` now redeliver the original job immediately (NATS Core has no broker-side delay). Before this release, those redeliveries could not be resolved by the worker.
- **Dependencies:** requires `basis-company/nats` **^1.0.3** and declares `illuminate/*` **^10–^13**. Laravel 10–13 apps need no changes.

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.6.5"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.6.3 to 1.6.4

- **No public API changes.** Patch release focused on PHPStan level 9 and mixed-type narrowing.
- **Contributors:** `composer analyse` now runs PHPStan **level 9**. Use `MixedTypes` for mixed config/JSON values instead of casts.
- **CI:** GitHub Actions Tests no longer install netcat; wait-for-NATS uses bash `/dev/tcp`.

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.6.4"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.6.2 to 1.6.3

- **No public API changes.** Patch release focused on documentation and examples.
- **Examples:** see [`docs/v2/examples/README.md`](docs/v2/examples/README.md) for reconnect, queue, ACL, outbox, trace context, request/reply, and idempotency snippets.

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.6.3"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.6.1 to 1.6.2

- **New reconnect helpers:** `NatsV2::reconnect()`, `ConnectionManager::reconnect()`, and `Client::reconnect()` recreate clients after a dropped session. Legacy `Nats::reconnect()` on `NatsManager` remains available.
- **Legacy connection fixes:** safer transport cleanup when reconnecting; no config changes required.

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.6.2"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.6.0 to 1.6.1

- **No public API changes.** Patch release focused on tests, CI, and documentation.
- **Contributors:** use `composer ci` locally (Pest, PHPStan, Pint, PHP-CS-Fixer). Optional coverage: `composer test:coverage` with PCOV or Xdebug and NATS running.

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.6.1"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.5.2 to 1.6.0

- **v2.7 advanced features:** optional W3C trace context on publish (`nats_basis.trace_context`, `NATS_TRACE_CONTEXT_INJECT`); subject-prefix routing to named connections (`nats_basis.connection_selection`, `NATS_CONNECTION_SUBJECT_PREFIXES`, `NatsV2::selectConnection()`); storage-agnostic transactional outbox helpers (`NatsOutboxMessage`, `NatsOutboxStoreContract`, `NatsOutboxDispatcher`, `NatsV2::dispatchOutbox()`, `nats_basis.outbox`). See [docs/v2/TRACE_CONTEXT.md](docs/v2/TRACE_CONTEXT.md), [docs/v2/CONNECTION_SELECTION.md](docs/v2/CONNECTION_SELECTION.md), [docs/v2/OUTBOX.md](docs/v2/OUTBOX.md), and [docs/v2/CLIENT_FEATURES.md](docs/v2/CLIENT_FEATURES.md).
- **Laravel 13:** When your application is on Laravel 13, ensure `composer.json` allows **`laravel/framework` ^13** and matching **`orchestra/testbench` ^11** for package development; Laravel 13 requires **PHP 8.3+** in your app (this package still supports PHP **8.2+** for Laravel 10–12).

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.6"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From 1.0.0 to 1.1.0

- **PHP:** Minimum PHP is now 8.2 (was 8.1). Ensure your environment meets this requirement.
- **Delayed jobs:** Enable via `queue.delayed.enabled` in your queue connection config or `config/nats.php`.
- **JetStream:** Use `Nats::jetstream()` for streams, consumers, and acknowledgements. See this package README for examples.

Update `composer.json`:

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.1"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

### From Pre-release to 1.0.0

No breaking changes. Simply update your `composer.json`:

```json
{
    "require": {
        "zaeem2396/laravel-nats": "^1.0"
    }
}
```

Run `composer update zaeem2396/laravel-nats` to upgrade.

---

[Unreleased]: https://github.com/zaeem2396/laravel-nats/compare/v1.7.0...HEAD
[1.7.0]: https://github.com/zaeem2396/laravel-nats/compare/v1.6.5...v1.7.0
[1.6.5]: https://github.com/zaeem2396/laravel-nats/compare/v1.6.4...v1.6.5
[1.6.4]: https://github.com/zaeem2396/laravel-nats/compare/v1.6.3...v1.6.4
[1.6.3]: https://github.com/zaeem2396/laravel-nats/compare/v1.6.2...v1.6.3
[1.6.2]: https://github.com/zaeem2396/laravel-nats/compare/v1.6.1...v1.6.2
[1.6.1]: https://github.com/zaeem2396/laravel-nats/compare/v1.6.0...v1.6.1
[1.6.0]: https://github.com/zaeem2396/laravel-nats/compare/v1.5.2...v1.6.0
[1.5.2]: https://github.com/zaeem2396/laravel-nats/compare/v1.5.1...v1.5.2
[1.5.1]: https://github.com/zaeem2396/laravel-nats/compare/v1.5.0...v1.5.1
[1.5.0]: https://github.com/zaeem2396/laravel-nats/compare/v1.4.0...v1.5.0
[1.4.0]: https://github.com/zaeem2396/laravel-nats/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/zaeem2396/laravel-nats/compare/v1.2.0...v1.3.0
[1.2.0]: https://github.com/zaeem2396/laravel-nats/compare/v1.1.1...v1.2.0
[1.1.1]: https://github.com/zaeem2396/laravel-nats/compare/v1.1.0...v1.1.1
[1.1.0]: https://github.com/zaeem2396/laravel-nats/releases/tag/v1.1.0
[1.0.0]: https://github.com/zaeem2396/laravel-nats/releases/tag/v1.0.0

