# v2 documentation index

**Release mapping:** v2.6 (security and config hardening) ships in package **1.5.0**; v2.7 advanced features ship in package **1.6.0**; **1.6.1** improves test coverage and CI; **1.6.2** adds reconnect helpers and legacy connection reliability fixes; **1.6.3** expands documentation and examples; **1.6.4** raises PHPStan to level 9; **1.6.5** verifies Laravel 12 compatibility and fixes queue dispatch from HTTP requests; **1.7.0** adds first-class message headers. See [ROADMAP.md](../ROADMAP.md) and [CHANGELOG.md](../../CHANGELOG.md).


The **NatsV2** stack (package **1.3.0+** for pub/sub; **1.4.0+** for basis JetStream, the **`nats_basis`** queue driver, optional idempotency, and observability including **`nats:ping`**; **1.5.0+** for security validation and optional subject ACL; **1.5.1** documentation refresh; **1.5.2** README/docs index and Docker setup refresh; **1.6.0+** for v2.7 trace context, connection selection, and outbox recipe; **1.6.1** test coverage and CI; **1.6.2** reconnect APIs and transport edge-case fixes; **1.6.3** documentation and examples; **1.6.4** PHPStan level 9; **1.6.5** Laravel 12 compatibility and queue fixes; **1.7.0** first-class message headers) is a **Laravel wrapper** around **[basis-company/nats](https://packagist.org/packages/basis-company/nats)** - use these pages for `NatsV2`, `config/nats_basis.php`, and the JSON envelope.

- [Guide](GUIDE.md)
- [Examples](examples/README.md)
- [Subscriber](SUBSCRIBER.md)
- [JetStream (NatsV2)](JETSTREAM.md)
- [Queue (`nats_basis`)](QUEUE.md)
- [Idempotency](IDEMPOTENCY.md)
- [Observability](OBSERVABILITY.md)
- [Security & ACL](SECURITY.md) (1.5.0+)
- [Client protocol features](CLIENT_FEATURES.md) (cluster seeds, request/no responders, headers, drain helper)
- [Message headers (HPUB)](HEADERS.md) (validation, JetStream, request/reply, inbound accessors) (1.7.0+)
- [Trace context](TRACE_CONTEXT.md) (W3C `traceparent` / `tracestate`) (1.6.0+)
- [Connection selection](CONNECTION_SELECTION.md) (subject-prefix routing to named connections) (1.6.0+)
- [Outbox recipe](OUTBOX.md) (1.6.0+)
- [Correlation headers](CORRELATION.md)
- [Migration & upgrade strategy](MIGRATION.md)
- [FAQ](FAQ.md)
