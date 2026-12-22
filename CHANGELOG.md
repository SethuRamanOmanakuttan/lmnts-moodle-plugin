# Changelog

All notable changes to `local_lmnts` (LMNTS Learning Companion for Moodle) are documented in this file.

## [0.2.1] - 2026-12-22 (`2026122202`)

### Fixed
- Navbar LMNTS launcher in `lib.php` now selects the most recently added visible LMNTS LTI activity (`ORDER BY cm.id DESC`) instead of the oldest (`ASC`), so adding a replacement LMNTS activity after ending an old class routes the navbar icon to the new class immediately.

## [0.2.0] - 2026-12-22 (`2026122201`)

### Changed
- Replaced the manual `webhook_secret` password input in `settings.php` with a read-only **Activity Sync Status** badge reflecting whether LMNTS has automatically provisioned a per-site signing key.
- Cleared local Docker default URLs (`http://172.17.0.1:4000`, `http://localhost:3000`) from `settings.php` so fresh production installs start clean and are populated automatically on connect.
- Increased outbound webhook timeouts in `classes/client.php` (`CURLOPT_CONNECTTIMEOUT` 1s → 3s, `CURLOPT_TIMEOUT` 2s → 10s) to prevent false `errno=28` timeouts in background adhoc tasks across internet latency.
- Extracted plugin into standalone repository structure with `README.md`, `CHANGELOG.md`, and `scripts/build-zip.sh`.

## [0.1.0] - 2026-12-21 (`2026122103`)

### Added
- Initial beta release for Moodle 4.5 LTS+.
- `local_lmnts_configure_sync` external Web Service for automatic per-platform HMAC webhook secret and URL provisioning on Connect / Disconnect.
- Dedicated `LMNTS Plugin Service` (`restrictedusers = 1`) and CSP-safe show-once token manager (`token.php`).
- Asynchronous activity and graded quiz observation streaming (`\local_lmnts\task\send_activity_event`) with HMAC-SHA256 signing (`X-LMNTS-Timestamp`, `X-LMNTS-Signature`).
- Course page LMNTS launcher drawer and `local_lmnts_add_evidence` competency evidence Web Service.
- Moodle Privacy API metadata provider.
