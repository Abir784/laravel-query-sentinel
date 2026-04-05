# Changelog

All notable changes to this project will be documented in this file.

## [0.1.0] - 2026-04-05

### Added
- Core query capture listener with SQL normalization and fingerprinting.
- Query event, fingerprint, aggregate, and alert state persistence tables.
- Percentile aggregation (p50/p95/p99) and top fingerprint dashboard views.
- Alert engine with cooldown, p95 checks, version regression detection, and N+1 heuristic.
- Notification channel abstraction with built-in log, mail, and Slack webhook channels.
- Install and prune artisan commands.
- Dashboard authorization gate support and configurable middleware.
- Initial package tests for capture flow and uniqueness alert behavior.

### Changed
- Added route-level exclusion defaults for internal monitoring routes.
- Reordered dashboard layout to show Recent Fingerprints first.

### Notes
- Initial public release.
