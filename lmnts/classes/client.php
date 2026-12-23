<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Signed HTTP client for sending fail-safe Moodle activity events to LMNTS.
 *
 * Includes a MUC-backed circuit breaker and Retry-After handling so backend
 * outages or rate limits never starve Moodle's background cron workers.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmnts;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * Fail-safe HMAC-SHA256 signed webhook client to lmnts-backend.
 */
class client {

    /** Consecutive transient failures before opening the circuit breaker. */
    private const FAILURE_THRESHOLD = 5;

    /** Minimum cooldown (seconds) when the circuit breaker opens after outage failures. */
    private const OUTAGE_COOLDOWN_SECONDS = 60;

    /** Maximum cooldown (seconds) capped for circuit breaker backoff. */
    private const MAX_COOLDOWN_SECONDS = 300;

    /** Lease duration (seconds) for a single half-open probe worker after cooldown expires. */
    private const HALF_OPEN_PROBE_SECONDS = 15;

    /**
     * Posts a signed Moodle activity exposure event to lmnts-backend.
     *
     * Never throws — returns true when delivered with HTTP 2xx.
     *
     * @param array $payload Event data (userid, courseid, cmid, modname, eventname, timecreated).
     * @return bool True when delivered with HTTP 2xx.
     */
    public static function send_activity_event(array $payload): bool {
        $result = self::send_activity_event_detailed($payload);
        return $result['ok'];
    }

    /**
     * Posts a signed Moodle activity event and returns structured delivery status
     * so adhoc tasks can distinguish transient (retryable) vs permanent failures.
     *
     * @param array $payload Event data.
     * @return array{ok: bool, retryable: bool, httpcode: int, retryafter: int, reason: string}
     */
    public static function send_activity_event_detailed(array $payload): array {
        $backendurl = lti_helper::validate_http_url((string)get_config('local_lmnts', 'backend_url'));
        $platformid = trim((string)get_config('local_lmnts', 'platform_id'));
        $deploymentid = trim((string)get_config('local_lmnts', 'deployment_id'));
        $secret = trim((string)get_config('local_lmnts', 'webhook_secret'));

        if ($backendurl === null || $platformid === '' || strlen($secret) < lti_helper::MIN_SECRET_LENGTH) {
            return [
                'ok' => false,
                'retryable' => false,
                'httpcode' => 0,
                'retryafter' => 0,
                'reason' => 'not_configured',
            ];
        }

        $openfor = self::get_circuit_open_remaining();
        if ($openfor > 0) {
            debugging("local_lmnts circuit breaker open ({$openfor}s remaining); deferring event", DEBUG_DEVELOPER);
            return [
                'ok' => false,
                'retryable' => true,
                'httpcode' => 0,
                'retryafter' => $openfor,
                'reason' => 'circuit_open',
            ];
        }

        if ($deploymentid === '') {
            $deploymentid = '1';
        }

        // Configured platform/deployment identifiers always take precedence over payload keys.
        $body = json_encode(array_merge($payload, [
            'platformId' => $platformid,
            'deploymentId' => $deploymentid,
        ]));

        if ($body === false) {
            return [
                'ok' => false,
                'retryable' => false,
                'httpcode' => 0,
                'retryafter' => 0,
                'reason' => 'json_encode_failed',
            ];
        }

        $timestamp = (string)time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$body}", $secret);
        $endpoint = $backendurl . '/api/v1/moodle/events';

        try {
            $curl = new \curl(['ignoresecurity' => false]);
            $curl->setHeader([
                'Content-Type: application/json',
                'Accept: application/json',
                "X-LMNTS-Timestamp: {$timestamp}",
                "X-LMNTS-Signature: sha256={$signature}",
            ]);
            $curl->post($endpoint, $body, [
                'CURLOPT_CONNECTTIMEOUT' => 3,
                'CURLOPT_TIMEOUT' => 10,
                'CURLOPT_RETURNTRANSFER' => true,
                'CURLOPT_FOLLOWLOCATION' => false,
            ]);
            $info = $curl->get_info();
            $code = (int)($info['http_code'] ?? 0);
            $errno = $curl->get_errno();

            if ($code >= 200 && $code < 300) {
                self::record_success();
                return [
                    'ok' => true,
                    'retryable' => false,
                    'httpcode' => $code,
                    'retryafter' => 0,
                    'reason' => 'ok',
                ];
            }

            // When Moodle's curl_security_helper blocks a URL (SSRF policy), curl never executes
            // and both http_code and errno remain 0. Treat as a permanent config/security block.
            if ($code === 0 && $errno === 0) {
                debugging('local_lmnts activity event blocked by Moodle cURL security settings', DEBUG_DEVELOPER);
                return [
                    'ok' => false,
                    'retryable' => false,
                    'httpcode' => 0,
                    'retryafter' => 0,
                    'reason' => 'blocked_by_security',
                ];
            }

            $retryafter = self::parse_retry_after($curl->getResponse());
            $isretryable = ($errno > 0 || $code === 408 || $code === 429 || $code >= 500);

            if ($isretryable) {
                $cooldown = self::record_transient_failure($code === 429, $retryafter);
                if ($cooldown > $retryafter) {
                    $retryafter = $cooldown;
                }
            }

            debugging(
                "local_lmnts activity event rejected/failed (http={$code}, errno={$errno}, retryable=" .
                ($isretryable ? '1' : '0') . ')',
                DEBUG_DEVELOPER
            );

            return [
                'ok' => false,
                'retryable' => $isretryable,
                'httpcode' => $code,
                'retryafter' => $retryafter,
                'reason' => $code > 0 ? "http_{$code}" : "curl_errno_{$errno}",
            ];
        } catch (\Throwable $e) {
            $cooldown = self::record_transient_failure(false, 0);
            debugging('local_lmnts activity event delivery failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [
                'ok' => false,
                'retryable' => true,
                'httpcode' => 0,
                'retryafter' => $cooldown,
                'reason' => 'exception',
            ];
        }
    }

    /**
     * Parses a numeric delay-seconds or RFC 9110 HTTP-date Retry-After header from Moodle curl response headers.
     *
     * @param array $headers Response headers map.
     * @return int Seconds to wait, or 0 if not present.
     */
    private static function parse_retry_after(array $headers): int {
        foreach ($headers as $key => $value) {
            if (strtolower((string)$key) === 'retry-after' && is_scalar($value)) {
                $trimmed = trim((string)$value);
                if ($trimmed === '') {
                    continue;
                }
                if (ctype_digit($trimmed)) {
                    return min(self::MAX_COOLDOWN_SECONDS, (int)$trimmed);
                }
                $parsedtime = strtotime($trimmed);
                if ($parsedtime !== false) {
                    $delta = $parsedtime - time();
                    return $delta > 0 ? min(self::MAX_COOLDOWN_SECONDS, $delta) : 0;
                }
            }
        }
        return 0;
    }

    /**
     * Returns seconds remaining on an open circuit breaker, or 0 if this worker may proceed.
     *
     * When the cooldown expires, grants a single-worker half-open probe lease so concurrent
     * cron workers do not stampede a recovering backend.
     *
     * @return int
     */
    private static function get_circuit_open_remaining(): int {
        try {
            $cache = \cache::make('local_lmnts', 'circuit_breaker');
            $state = $cache->get('state');
            if (!is_array($state)) {
                return 0;
            }
            $now = time();
            $openuntil = (int)($state['open_until'] ?? 0);
            if ($openuntil > $now) {
                return $openuntil - $now;
            }
            if ($openuntil > 0) {
                $probeuntil = (int)($state['probe_until'] ?? 0);
                if ($probeuntil > $now) {
                    return $probeuntil - $now;
                }
                // Claim the single-worker half-open probe lease.
                $state['probe_until'] = $now + self::HALF_OPEN_PROBE_SECONDS;
                $cache->set('state', $state);
            }
        } catch (\Throwable $e) {
            // Never block delivery if cache is unavailable.
        }
        return 0;
    }

    /**
     * Resets the circuit breaker after a successful HTTP 2xx response.
     */
    private static function record_success(): void {
        try {
            $cache = \cache::make('local_lmnts', 'circuit_breaker');
            if ($cache->get('state') !== false) {
                $cache->delete('state');
            }
        } catch (\Throwable $e) {
            // Ignore cache errors.
        }
    }

    /**
     * Records a transient failure and opens the circuit breaker with exponential backoff
     * when the failure threshold is reached or HTTP 429 rate limiting is signaled.
     *
     * @param bool $isratelimited Whether HTTP 429 was received.
     * @param int $retryafter Optional Retry-After header value in seconds.
     * @return int Active cooldown in seconds if circuit was opened, or 0 otherwise.
     */
    private static function record_transient_failure(bool $isratelimited, int $retryafter): int {
        try {
            $cache = \cache::make('local_lmnts', 'circuit_breaker');
            $state = $cache->get('state');
            $failures = is_array($state) ? (int)($state['failures'] ?? 0) : 0;
            $trips = is_array($state) ? (int)($state['trips'] ?? 0) : 0;
            $failures++;
            $openuntil = 0;
            $cooldown = 0;

            if ($isratelimited) {
                $trips++;
                $cooldown = min(self::MAX_COOLDOWN_SECONDS, max(15, $retryafter));
                $openuntil = time() + $cooldown;
            } elseif ($failures >= self::FAILURE_THRESHOLD) {
                $trips++;
                $backoff = self::OUTAGE_COOLDOWN_SECONDS * (2 ** min(3, $trips - 1));
                $cooldown = min(self::MAX_COOLDOWN_SECONDS, max($backoff, $retryafter));
                $openuntil = time() + $cooldown;
            }

            $cache->set('state', [
                'failures' => $failures,
                'trips' => $trips,
                'open_until' => $openuntil,
                'probe_until' => 0,
            ]);
            return $cooldown;
        } catch (\Throwable $e) {
            // Ignore cache errors.
            return 0;
        }
    }
}
