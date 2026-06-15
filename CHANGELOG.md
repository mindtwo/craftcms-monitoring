# Changelog

All notable changes to `mindtwo/craftcms-monitoring` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 1.0.0 - 2026-06-13

Initial release.

### Added

- Craft CMS plugin (Craft 4/5): Craft/plugin/live-database/environment collectors, console push command with --dry-run and --queue (queue job included), signed pull endpoint (/api/m2-monitoring) with throttling and caching, CP settings with env placeholders, fully testable CraftApi adapter.
- HMAC-SHA256 request authentication with replay protection, shared with the whole suite.
