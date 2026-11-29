# Laravel NATS Documentation Index

Use this page as the quick-access map for package docs.

## Core

- v2 overview: [`v2/README.md`](v2/README.md)
- v2 guide: [`v2/GUIDE.md`](v2/GUIDE.md)
- migration strategy: [`v2/MIGRATION.md`](v2/MIGRATION.md)
- roadmap: [`ROADMAP.md`](ROADMAP.md)
- changelog: [`../CHANGELOG.md`](../CHANGELOG.md)

## Messaging

- subscriber: [`v2/SUBSCRIBER.md`](v2/SUBSCRIBER.md)
- JetStream: [`v2/JETSTREAM.md`](v2/JETSTREAM.md)
- queue driver (`nats_basis`): [`v2/QUEUE.md`](v2/QUEUE.md)
- connection selection: [`v2/CONNECTION_SELECTION.md`](v2/CONNECTION_SELECTION.md)
- outbox recipe: [`v2/OUTBOX.md`](v2/OUTBOX.md)

## Production

- security + ACL: [`v2/SECURITY.md`](v2/SECURITY.md)
- observability: [`v2/OBSERVABILITY.md`](v2/OBSERVABILITY.md)
- idempotency: [`v2/IDEMPOTENCY.md`](v2/IDEMPOTENCY.md)
- correlation headers: [`v2/CORRELATION.md`](v2/CORRELATION.md)
- message headers (HPUB): [`v2/HEADERS.md`](v2/HEADERS.md)
- trace context: [`v2/TRACE_CONTEXT.md`](v2/TRACE_CONTEXT.md)
- protocol features: [`v2/CLIENT_FEATURES.md`](v2/CLIENT_FEATURES.md)

## Quality And CI

- local checks: run `composer ci` (Pest, PHPStan **level 9**, Pint, PHP-CS-Fixer)
- static analysis: `composer analyse` (`phpstan.neon`, PHPStan 1.x maximum level)
- workflows: Tests, Static Analysis, Code Style, Pint (see repository `.github/workflows/`)

## Help And Examples

- FAQ: [`v2/FAQ.md`](v2/FAQ.md)
- examples index: [`v2/examples/README.md`](v2/examples/README.md)
- reconnect (1.6.2+): [`v2/examples/11-reconnect.md`](v2/examples/11-reconnect.md)
- queue (`nats_basis`): [`v2/examples/12-queue-nats-basis.md`](v2/examples/12-queue-nats-basis.md)
- security / ACL: [`v2/examples/13-security-acl.md`](v2/examples/13-security-acl.md)
- outbox: [`v2/examples/14-outbox.md`](v2/examples/14-outbox.md)
- trace context: [`v2/examples/15-trace-context.md`](v2/examples/15-trace-context.md)
- request / reply: [`v2/examples/16-request-reply.md`](v2/examples/16-request-reply.md)
- idempotency: [`v2/examples/17-idempotency.md`](v2/examples/17-idempotency.md)
