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
use local_lmnts\client;

defined('MOODLE_INTERNAL') || die();

/**
 * Delivers one queued Moodle activity observation payload to lmnts-backend.
 */
class send_activity_event extends adhoc_task {

    /**
     * Execute async webhook delivery.
     */
    public function execute(): void {
        if (!get_config('local_lmnts', 'enable_activity_stream')) {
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
        client::send_activity_event($payload);
    }
}
