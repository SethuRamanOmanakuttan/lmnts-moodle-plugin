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
 * External web service wrapping \core_competency\api::add_evidence().
 *
 * Moodle core's web services only expose manual competency grade overrides
 * (grade_competency_in_course). This endpoint lets LMNTS record ordinary
 * exposure (ACTION_LOG) and verified mastery (ACTION_COMPLETE) evidence under
 * LMNTS's own name without overriding manual educator grades.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmnts\external;

use context_course;
use core_competency\api as competency_api;
use core_competency\course_competency;
use core_competency\evidence;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use invalid_parameter_exception;
use local_lmnts\lti_helper;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Records LMNTS exposure or verified mastery evidence on a Moodle competency.
 */
class add_evidence extends external_api {

    /**
     * Define parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT, 'Moodle user ID'),
            'competencyid' => new external_value(PARAM_INT, 'Moodle competency ID'),
            'courseid' => new external_value(PARAM_INT, 'Moodle course ID'),
            'action' => new external_value(PARAM_ALPHA, 'Evidence action: "log" (exposure) or "complete" (verified mastery)'),
            'summary' => new external_value(PARAM_TEXT, 'Short summary inserted into evidence description', VALUE_DEFAULT, 'LMNTS'),
            'url' => new external_value(PARAM_URL, 'Optional URL back to the LMNTS scope/evidence', VALUE_DEFAULT, null),
            'grade' => new external_value(PARAM_INT, 'Optional competency scale grade ID (for complete action)', VALUE_DEFAULT, null),
            'note' => new external_value(PARAM_TEXT, 'Optional note attached to evidence', VALUE_DEFAULT, null),
        ]);
    }

    /**
     * Execute evidence creation.
     *
     * @param int $userid
     * @param int $competencyid
     * @param int $courseid
     * @param string $action
     * @param string $summary
     * @param string|null $url
     * @param int|null $grade
     * @param string|null $note
     * @return array
     */
    public static function execute(
        int $userid,
        int $competencyid,
        int $courseid,
        string $action,
        string $summary = 'LMNTS',
        ?string $url = null,
        ?int $grade = null,
        ?string $note = null
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'userid' => $userid,
            'competencyid' => $competencyid,
            'courseid' => $courseid,
            'action' => $action,
            'summary' => $summary,
            'url' => $url,
            'grade' => $grade,
            'note' => $note,
        ]);

        global $DB;

        if ((int)$params['courseid'] <= SITEID) {
            throw new invalid_parameter_exception('courseid must be a valid course ID.');
        }

        $context = context_course::instance($params['courseid']);
        self::validate_context($context);
        require_capability('local/lmnts:recordevidence', $context);

        if (!competency_api::is_enabled()) {
            throw new moodle_exception('competenciesdisabled', 'local_lmnts');
        }

        if (isguestuser($params['userid']) || !$DB->record_exists('user', [
            'id' => $params['userid'],
            'deleted' => 0,
            'suspended' => 0,
        ])) {
            throw new invalid_parameter_exception('Target user does not exist or is suspended.');
        }
        if (!is_enrolled($context, $params['userid'], '', true)) {
            throw new invalid_parameter_exception('Target user is not actively enrolled in this course.');
        }
        if (!course_competency::record_exists_select(
            'courseid = :courseid AND competencyid = :competencyid',
            ['courseid' => $params['courseid'], 'competencyid' => $params['competencyid']]
        )) {
            throw new invalid_parameter_exception('Target competency is not linked to this course.');
        }

        $cleanurl = null;
        if ($params['url'] !== null && trim((string)$params['url']) !== '') {
            $cleanurl = lti_helper::validate_http_url((string)$params['url']);
            if ($cleanurl === null) {
                throw new invalid_parameter_exception('url must be a valid http(s) URL without embedded credentials.');
            }
        }

        if ($params['action'] === 'log') {
            $moodleaction = evidence::ACTION_LOG;
            $descid = 'evidence_exposed';
            $effectivegrade = null; // Exposure never sets a competency grade.
        } elseif ($params['action'] === 'complete') {
            if ($params['grade'] === null || (int)$params['grade'] <= 0) {
                throw new invalid_parameter_exception(
                    'grade must be a positive competency scale grade ID when action is "complete".'
                );
            }
            $moodleaction = evidence::ACTION_COMPLETE;
            $descid = 'evidence_verified';
            $effectivegrade = (int)$params['grade'];
        } else {
            throw new invalid_parameter_exception('action must be "log" or "complete"');
        }

        $record = competency_api::add_evidence(
            $params['userid'],
            $params['competencyid'],
            $context,
            $moodleaction,
            $descid,
            'local_lmnts',
            $params['summary'],
            false,
            $cleanurl,
            $effectivegrade,
            null,
            $params['note'] ?: null,
            false // Never silently override a manual teacher competency grade.
        );

        return [
            'evidenceid' => (int)$record->get('id'),
            'userid' => (int)$params['userid'],
            'competencyid' => (int)$params['competencyid'],
            'action' => $params['action'],
        ];
    }

    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'evidenceid' => new external_value(PARAM_INT, 'Created Moodle evidence record ID'),
            'userid' => new external_value(PARAM_INT, 'Moodle user ID'),
            'competencyid' => new external_value(PARAM_INT, 'Moodle competency ID'),
            'action' => new external_value(PARAM_ALPHA, 'Recorded action ("log" or "complete")'),
        ]);
    }
}
