# Changelog

All notable changes to `local_lmnts` (LMNTS Learning Companion for Moodle) are documented in this file.

## [0.3.1] - 2026-12-23 (`2026122301`)

### Fixed
- Registered concrete `mod_*\event\course_module_viewed` observers in `db/events.php` (Moodle does not dispatch concrete module view events to the abstract `\core\event\course_module_viewed` base class).
- Replaced all `else if` statements with `elseif` for Moodle CodeChecker (`moodle-cs`) compliance.
- Distinguished Moodle `curl_security_helper` SSRF blocks (`http_code === 0 && errno === 0`) as non-retryable permanent errors instead of retrying for 24h.
- Hardened the MUC circuit breaker in `client.php` with single-worker half-open probe leasing, exponential outage backoff (60s -> 120s -> 240s -> 300s), RFC 9110 HTTP-date `Retry-After` parsing, and jittered adhoc task rescheduling in `send_activity_event` when `retryafter > 0`.
- Scoped LTI URL matching in `lti_helper.php` to the configured `backend_url` host instead of matching any third-party `%/api/v1/lti%` tool.
- Validated that `local_lmnts_add_evidence` receives a positive competency scale `grade` when `action === "complete"` before calling `\core_competency\api::add_evidence()`.
- Added Moodle core confirmation modals (`data-confirmation="modal"`) to the Rotate Token and Revoke Token actions in `token_manager.mustache`.

## [0.3.0] - 2026-12-23 (`2026122300`)

### Security & Privacy
- Removed hardcoded `http://localhost:3000` fallback in `lib.php`; navbar launcher now stays hidden until a course LTI activity or valid `frontend_url` is configured.
- Revoking the Web Service sync token in `token.php` now also clears `webhook_secret` so outbound activity streaming stops immediately, and emits standard `\core\event\webservice_token_deleted` audit events.
- Wrapped token Generate / Rotate / Revoke in a delegated DB transaction, cleaned up previous authorized service users on Rotate, and implemented Post/Redirect/Get (PRG) with one-time session flash so browser refreshes never re-rotate the active token.
- Hardened `local_lmnts_add_evidence` to verify Moodle competencies are enabled, the target user is active and actively enrolled, the competency belongs to the target course, and optional `url` is valid `http(s)` without embedded credentials.
- Disconnecting via `local_lmnts_configure_sync` (`webhooksecret = ""`) now clears stale `platform_id`, `backend_url`, and `frontend_url`.
- Added `stream_only_linked_courses` setting (enabled by default) for GDPR data minimization and declared missing `modname` and `activityname` fields in the Privacy API provider.
- Explicitly disabled HTTP redirect following (`CURLOPT_FOLLOWLOCATION => false`) in `client.php` and ensured configured `platformId`/`deploymentId` cannot be overridden by payload keys.

### Reliability, Cooldowns & Performance
- Added MUC caches (`course_lti`, `event_cooldown`, `circuit_breaker`) in `db/caches.php`.
- Added a MUC-backed circuit breaker and `Retry-After` handling in `client.php` plus retryable exception propagation (with 24h stale-event TTL) in `send_activity_event` so transient 5xx/429/timeout failures retry cleanly via Moodle adhoc backoff without starving cron workers.
- Added a 5-minute per-`(userid, cmid)` cooldown for `course_module_viewed` events and gated observer queueing on `lti_helper::is_sync_configured()` to prevent `mdl_task_adhoc` bloat on unconnected sites.
- Fixed `course_module_completion_updated` resolving `modname` to `'core'` (now resolved via `get_fast_modinfo()`), filtered out `COMPLETION_INCOMPLETE` resets and LTI completions, and stopped dropping cron auto-submitted timed quiz attempts.
- Replaced raw `LOWER(...) LIKE` SQL with cross-DB `$DB->sql_like()` and cached course LTI lookups.
- Optimized `pix/icon.png` from 895 KB (1254×1254) to 128×128 PNG.

### Moodle Marketplace Compliance
- Migrated `token.php` and `lib.php` HTML to Mustache templates (`templates/token_manager.mustache`, `templates/navbar_launcher.mustache`), replaced inline `js_init_code` with Moodle core `core/copy_to_clipboard` AMD module, and localized all remaining UI strings.
- Fixed keyboard `:focus-visible` outline in `styles.css` for WCAG 2.1 AA compliance.
- Removed dead no-op hook (`db/hooks.php`, `classes/hook_callbacks.php`), unused `local/lmnts:manage` capability, stale language strings, and deprecated `externallib.php` require.
- Added PHPUnit test `tests/privacy/provider_test.php`.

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
