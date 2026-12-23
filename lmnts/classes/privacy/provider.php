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
 * Privacy API provider for local_lmnts.
 *
 * Declares all personal data transmitted to the external LMNTS service (an
 * explicit Moodle Marketplace approval requirement for SaaS connectors).
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmnts\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider declaring external data sent to LMNTS.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Describe external personal data transmitted by local_lmnts.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link(
            'lmnts_saas',
            [
                'userid' => 'privacy:metadata:lmnts_saas:userid',
                'courseid' => 'privacy:metadata:lmnts_saas:courseid',
                'cmid' => 'privacy:metadata:lmnts_saas:cmid',
                'modname' => 'privacy:metadata:lmnts_saas:modname',
                'activityname' => 'privacy:metadata:lmnts_saas:activityname',
                'eventname' => 'privacy:metadata:lmnts_saas:eventname',
                'timecreated' => 'privacy:metadata:lmnts_saas:timecreated',
                'score' => 'privacy:metadata:lmnts_saas:score',
                'attempt' => 'privacy:metadata:lmnts_saas:attempt',
            ],
            'privacy:metadata:lmnts_saas'
        );

        return $collection;
    }

    /**
     * No local plugin tables store personal data inside Moodle.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    /**
     * No local plugin tables store personal data inside Moodle.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        // Data is held in the external LMNTS service, not in local_lmnts DB tables.
    }

    /**
     * Export user data (none stored in local_lmnts tables).
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        // Nothing stored in Moodle DB by local_lmnts.
    }

    /**
     * Delete all data for all users in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        // Nothing stored in Moodle DB by local_lmnts.
    }

    /**
     * Delete user data for a single user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        // Nothing stored in Moodle DB by local_lmnts; external erasure is triggered via LMNTS identity deletion.
    }

    /**
     * Delete data for multiple users in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        // Nothing stored in Moodle DB by local_lmnts.
    }
}
