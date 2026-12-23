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
 * Adhoc task delivering signed Moodle activity/quiz observations to LMNTS
 * asynchronously so learner page loads are never delayed.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmnts\task;

use core\task\adhoc_task;
use core\task\manager as task_manager;
use local_lmnts\client;
use local_lmnts\lti_helper;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Delivers one queued Moodle activity observation payload to lmnts-backend.
 */
class send_activity_event extends adhoc_task {

    /** Maximum age (seconds) of a queued event before dropping stale retries. */
    private const MAX_EVENT_AGE_SECONDS = 86400;

    /**
     * Execute async webhook delivery.
     *
     * Throws on transient/retryable failures (5xx, 429, network timeout, open circuit)
     * so Moodle's adhoc task runner retries with exponential faildelay backoff.
     */
    public function execute(): void {
        if (!get_config('local_lmnts', 'enable_activity_stream') || !lti_helper::is_sync_configured()) {
            return;
        }
        $data = $this->get_custom_data();
        if (!is_object($data)) {
            return;
        }
        $payload = (array)$data;
        if (empty($payload['userid']) || empty($payload['courseid']) || empty($payload['cmid'])) {
            return;
        }
        if (!empty($payload['timecreated']) && (time() - (int)$payload['timecreated']) > self::MAX_EVENT_AGE_SECONDS) {
            debugging('local_lmnts dropping stale activity event older than 24h', DEBUG_DEVELOPER);
            return;
        }

        $result = client::send_activity_event_detailed($payload);
        if (!$result['ok'] && $result['retryable']) {
            // Respect Retry-After / circuit-breaker cooldown by rescheduling with small jitter
            // instead of failing hundreds of queued tasks in cron logs during a brief outage.
            if (!empty($result['retryafter']) && (int)$result['retryafter'] > 0) {
                $delay = (int)$result['retryafter'] + random_int(0, 10);
                $next = new self();
                $next->set_custom_data($payload);
                $next->set_next_run_time(time() + $delay);
                task_manager::queue_adhoc_task($next, false);
                return;
            }
            throw new moodle_exception('event_delivery_retry', 'local_lmnts', '', $result['reason']);
        }
    }
}
