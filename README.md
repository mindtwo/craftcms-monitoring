# mindtwo/craftcms-monitoring

[![Tests](https://github.com/mindtwo/craftcms-monitoring/actions/workflows/tests.yml/badge.svg)](https://github.com/mindtwo/craftcms-monitoring/actions/workflows/tests.yml)
[![PHPStan Level 8](https://img.shields.io/badge/PHPStan-level%208-brightgreen)](phpstan.neon.dist)
[![Craft 4–5](https://img.shields.io/badge/craft-4%20%7C%205-orange)](composer.json)
[![License: MIT](https://img.shields.io/badge/license-MIT-lightgrey)](LICENSE.md)

Craft CMS plugin of the mindtwo monitoring suite. On top of
[`mindtwo/base-monitoring`](https://github.com/mindtwo/base-monitoring) — which collects OS,
web server, database, Node.js, system stats, Composer/npm packages, security audits, licenses
and git status — this plugin adds:

- **Craft collectors** — Craft version + edition (matched against endoflife.date as
  `craft-cms`), installed plugins with versions and enabled state, the **live database server
  version** from the actual connection (MariaDB-aware), and operational state (`devMode`,
  environment).
- **Push** — `php craft mindtwo-monitoring/push` for cron, optionally `--queue` to run the
  delivery as a Craft queue job.
- **Pull** — a signed `GET /api/m2-monitoring` endpoint with rate limiting (throttling),
  optional IP allow-listing and cached snapshots.
- **Control panel settings** — with Craft-style env placeholders (`$MONITORING_SECRET`), so
  secrets stay in the environment.

## Installation

```bash
composer require mindtwo/craftcms-monitoring
php craft plugin/install mindtwo-monitoring
```

Configure under **Settings → Monitoring** (use env suggestions for the credentials) or rely
entirely on environment variables:

```dotenv
MONITORING_PROJECT_KEY=prj_live_8f3a…
MONITORING_SECRET=base64-encoded-shared-secret
```

Priority chain per the suite spec: control panel settings → `MONITORING_*` environment
variables → secure defaults. Further variables: `MONITORING_ENDPOINT`,
`MONITORING_IP_ALLOW_LIST`, `MONITORING_ROUTE_ENABLED`, `MONITORING_ROUTE_CACHE` (default
300 s), `MONITORING_RATE_LIMIT` (default 10/min), `MONITORING_SIGNATURE_TOLERANCE` (default
300 s), `MONITORING_TIMEOUT`.

## Scheduled push

Craft has no built-in scheduler — wire the console command to cron:

```cron
0 3 * * * /usr/bin/php /var/www/example/craft mindtwo-monitoring/push >> /dev/null 2>&1
```

Flags: `--dry-run` prints the payload instead of sending (`--compact` switches it from
pretty to compact JSON); `--queue` dispatches a `PushSnapshotJob` to the Craft queue
instead of pushing inline.

## Local inspection

```bash
php craft mindtwo-monitoring/show          # metric/status/details table (--json for the payload)
php craft mindtwo-monitoring/collectors    # registered collectors and their support status
```

## The pull endpoint

`GET /api/m2-monitoring` returns the current snapshot as JSON, guarded in this order:
rate limit (429) → IP allow-list (403) → configuration guard (503) → HMAC signature with
replay window (401) → cached snapshot (200).

```text
X-Monitoring-Key:       <project key>
X-Monitoring-Timestamp: <unix timestamp>
X-Monitoring-Signature: hex( hmac_sha256( "<timestamp>.<raw request body>", secret ) )
```

## Architecture note

All decision logic is unit-tested against a `CraftApi` interface — versions, plugin info, the
DB connection, caching and env access pass through it, with a guarded `Craft::$app` native
implementation. The Craft glue (plugin class, controllers, job) stays thin and is covered by
PHPStan level 8.

## Development

```bash
composer install
composer check    # pint --test + phpstan (level 8) + pest
```

## Security

If you discover a security issue, please email [info@mindtwo.de](mailto:info@mindtwo.de)
instead of opening a public issue.

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
