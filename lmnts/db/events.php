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
 * Event observer registrations for local_lmnts.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    // Moodle dispatches concrete module view events (not the abstract \core\event\course_module_viewed base class).
    [
        'eventname' => '\mod_assign\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_book\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_choice\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_data\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_feedback\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_folder\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_forum\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_glossary\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_h5pactivity\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_lesson\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_page\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_quiz\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_resource\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_scorm\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_url\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_wiki\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_workshop\event\course_module_viewed',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\core\event\course_module_completion_updated',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_assign\event\assessable_submitted',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_assign\event\submission_graded',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
    [
        'eventname' => '\mod_quiz\event\attempt_submitted',
        'callback'  => '\local_lmnts\observer::handle_activity_event',
        'internal'  => false,
    ],
];
