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
 * Web service function definitions for local_lmnts.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_lmnts_add_evidence' => [
        'classname' => 'local_lmnts\external\add_evidence',
        'description' => 'Record LMNTS learning exposure (ACTION_LOG) or verified mastery (ACTION_COMPLETE) competency evidence.',
        'type' => 'write',
        'capabilities' => 'local/lmnts:recordevidence',
        'ajax' => false,
    ],
    'local_lmnts_configure_sync' => [
        'classname' => 'local_lmnts\external\configure_sync',
        'description' => 'Provision or clear per-platform LMNTS webhook signing secret and sync identifiers.',
        'type' => 'write',
        'capabilities' => 'moodle/site:config',
        'ajax' => false,
    ],
];

$services = [
    'LMNTS Plugin Service' => [
        'functions' => [
            'local_lmnts_add_evidence',
            'local_lmnts_configure_sync',
            'core_competency_create_competency_framework',
            'core_competency_create_competency',
            'core_competency_add_competency_to_course',
            'core_competency_list_course_competencies',
            'core_course_get_courses',
            'core_course_get_contents',
        ],
        'shortname' => 'local_lmnts_service',
        'restrictedusers' => 1,
        'enabled' => 1,
    ],
];
