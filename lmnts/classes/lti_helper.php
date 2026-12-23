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
 * Shared configuration, URL validation, and cached LTI lookup helpers for local_lmnts.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmnts;

defined('MOODLE_INTERNAL') || die();

/**
 * Helper utilities for LMNTS sync configuration and course LTI discovery.
 */
class lti_helper {

    /** Minimum required length for the HMAC webhook signing secret. */
    public const MIN_SECRET_LENGTH = 32;

    /**
     * Validates an HTTP(S) URL with no embedded credentials.
     *
     * @param string $url Raw URL string.
     * @return string|null Normalized URL without trailing slash, or null if invalid/empty.
     */
    public static function validate_http_url(string $url): ?string {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }
        $parsed = parse_url($trimmed);
        if ($parsed === false) {
            return null;
        }
        $scheme = strtolower((string)($parsed['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || empty($parsed['host'])) {
            return null;
        }
        if (!empty($parsed['user']) || !empty($parsed['pass'])) {
            return null;
        }
        return rtrim($trimmed, '/');
    }

    /**
     * Checks whether outbound webhook activity sync is fully configured.
     *
     * @return bool
     */
    public static function is_sync_configured(): bool {
        $backendurl = self::validate_http_url((string)get_config('local_lmnts', 'backend_url'));
        $platformid = trim((string)get_config('local_lmnts', 'platform_id'));
        $secret = trim((string)get_config('local_lmnts', 'webhook_secret'));

        return $backendurl !== null
            && $platformid !== ''
            && strlen($secret) >= self::MIN_SECRET_LENGTH;
    }

    /**
     * Returns the most recently added visible LMNTS LTI course module ID in a course,
     * or 0 if no LMNTS LTI activity is present.
     *
     * Uses Moodle's modinfo cache to skip DB queries on courses without LTI activities,
     * and caches the resolved result in MUC (`course_lti`) with cross-DB `sql_like()`.
     *
     * @param int $courseid Moodle course ID.
     * @return int Course module ID or 0.
     */
    public static function get_course_lti_cmid(int $courseid): int {
        global $DB;

        if ($courseid <= SITEID) {
            return 0;
        }

        $cache = null;
        $cachekey = 'c_' . $courseid;
        try {
            $cache = \cache::make('local_lmnts', 'course_lti');
            $cached = $cache->get($cachekey);
            if ($cached !== false) {
                return (int)$cached;
            }
        } catch (\Throwable $e) {
            debugging('local_lmnts course_lti cache read failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        $resolvedcmid = 0;
        try {
            // Fast path: if the course has no LTI instances at all, skip the DB query entirely.
            $modinfo = get_fast_modinfo($courseid);
            $ltiinstances = $modinfo->get_instances_of('lti');
            if (!empty($ltiinstances)) {
                $like1 = $DB->sql_like('l.name', ':lmnts1', false);
                $like2 = $DB->sql_like('t.name', ':lmnts2', false);
                $matchclauses = [$like1, $like2];
                $params = [
                    'courseid' => $courseid,
                    'lmnts1' => '%lmnts%',
                    'lmnts2' => '%lmnts%',
                ];

                // Scope URL matching strictly to the configured LMNTS backend host so unrelated
                // third-party LTI tools using /api/v1/lti are never misidentified as LMNTS.
                $backendurl = self::validate_http_url((string)get_config('local_lmnts', 'backend_url'));
                $backendhost = $backendurl !== null ? (string)(parse_url($backendurl, PHP_URL_HOST) ?? '') : '';
                if ($backendhost !== '') {
                    $escapedhost = $DB->sql_like_escape($backendhost);
                    $matchclauses[] = $DB->sql_like('t.baseurl', ':lmnts3', false);
                    $matchclauses[] = $DB->sql_like('l.toolurl', ':lmnts4', false);
                    $params['lmnts3'] = '%' . $escapedhost . '%/api/v1/lti%';
                    $params['lmnts4'] = '%' . $escapedhost . '%/api/v1/lti%';
                }

                $matchsql = implode(' OR ', $matchclauses);

                $sql = "SELECT cm.id
                          FROM {course_modules} cm
                          JOIN {modules} m ON m.id = cm.module AND m.name = 'lti'
                          JOIN {course_sections} cs ON cs.id = cm.section AND cs.visible = 1
                          JOIN {lti} l ON l.id = cm.instance
                     LEFT JOIN {lti_types} t ON t.id = l.typeid
                         WHERE cm.course = :courseid
                           AND cm.visible = 1
                           AND cm.deletioninprogress = 0
                           AND ({$matchsql})
                      ORDER BY cm.id DESC";

                $records = $DB->get_records_sql(
                    $sql,
                    $params,
                    0,
                    5
                );
                foreach ($records as $record) {
                    $candidateid = (int)$record->id;
                    if ($candidateid > 0 && isset($modinfo->cms[$candidateid])) {
                        $resolvedcmid = $candidateid;
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            debugging('local_lmnts course LTI lookup failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return 0;
        }

        if ($cache !== null) {
            try {
                $cache->set($cachekey, $resolvedcmid);
            } catch (\Throwable $e) {
                debugging('local_lmnts course_lti cache write failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        return $resolvedcmid;
    }
}
