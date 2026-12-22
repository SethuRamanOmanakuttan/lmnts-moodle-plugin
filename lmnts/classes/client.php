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

    /**
     * Posts a signed Moodle activity exposure event to lmnts-backend.
     *
     * Never throws — a slow or offline LMNTS backend must never break or delay
     * a student's Moodle page load.
     *
     * @param array $payload Event data (userid, courseid, cmid, modname, eventname, timecreated).
     * @return bool True when delivered with HTTP 2xx.
     */
    public static function send_activity_event(array $payload): bool {
        $backendurl = trim((string)get_config('local_lmnts', 'backend_url'));
        $platformid = trim((string)get_config('local_lmnts', 'platform_id'));
        $deploymentid = trim((string)get_config('local_lmnts', 'deployment_id'));
        $secret = trim((string)get_config('local_lmnts', 'webhook_secret'));

        if ($backendurl === '' || $platformid === '' || strlen($secret) < 16) {
            return false;
        }
        $parsed = parse_url($backendurl);
        $scheme = strtolower((string)($parsed['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || empty($parsed['host']) || !empty($parsed['user']) || !empty($parsed['pass'])) {
            debugging('local_lmnts: refusing to send event to invalid backend_url', DEBUG_DEVELOPER);
            return false;
        }
        if ($deploymentid === '') {
            $deploymentid = '1';
        }

        $body = json_encode(array_merge([
            'platformId' => $platformid,
            'deploymentId' => $deploymentid,
        ], $payload));

        if ($body === false) {
            return false;
        }

        $timestamp = (string)time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$body}", $secret);
        $endpoint = rtrim($backendurl, '/') . '/api/v1/moodle/events';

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
            ]);
            $info = $curl->get_info();
            $code = (int)($info['http_code'] ?? 0);
            if ($code < 200 || $code >= 300) {
                $errno = $curl->get_errno();
                debugging("local_lmnts activity event rejected/blocked (http={$code}, errno={$errno})", DEBUG_DEVELOPER);
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            debugging('local_lmnts activity event delivery failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }
}
