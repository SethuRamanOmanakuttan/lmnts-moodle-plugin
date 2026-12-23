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
 * Core callbacks for local_lmnts (top navbar launcher button).
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Renders the LMNTS launcher button in Moodle's top navigation bar on course pages.
 *
 * @param \renderer_base $renderer
 * @return string
 */
function local_lmnts_render_navbar_output(\renderer_base $renderer): string {
    global $PAGE;

    if (during_initial_install() || (defined('CLI_SCRIPT') && CLI_SCRIPT) || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)) {
        return '';
    }
    if (!get_config('local_lmnts', 'enable_drawer')) {
        return '';
    }
    if (!isloggedin() || isguestuser()) {
        return '';
    }
    $course = $PAGE->course;
    if (empty($course) || (int)$course->id <= SITEID) {
        return '';
    }
    if (!has_capability('local/lmnts:use', $PAGE->context)) {
        return '';
    }

    $courseid = (int)$course->id;

    // Prefer launching via this course's LMNTS LTI activity (SSO + course context),
    // falling back to the configured LMNTS web app URL if present. Never fall back to localhost.
    $launchurl = null;
    $lticmid = \local_lmnts\lti_helper::get_course_lti_cmid($courseid);
    if ($lticmid > 0) {
        try {
            $modinfo = get_fast_modinfo($courseid);
            if (isset($modinfo->cms[$lticmid]) && $modinfo->cms[$lticmid]->uservisible) {
                $launchurl = (new \moodle_url('/mod/lti/launch.php', ['id' => $lticmid]))->out(false);
            }
        } catch (\Throwable $e) {
            debugging('local_lmnts modinfo visibility check failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    if ($launchurl === null) {
        $launchurl = \local_lmnts\lti_helper::validate_http_url((string)get_config('local_lmnts', 'frontend_url'));
    }

    // Do not render a broken launcher when neither a course LTI activity nor a valid frontend URL is configured.
    if ($launchurl === null) {
        return '';
    }

    $coursename = format_string($course->fullname, true, ['context' => $PAGE->context, 'escape' => false]);
    $modulename = '';
    $cmid = 0;
    $cm = $PAGE->cm;
    if (!empty($cm)) {
        $cmid = (int)$cm->id;
        $modulename = format_string($cm->name, true, ['context' => $PAGE->context, 'escape' => false]);
    }

    $contextlabel = $modulename !== '' ? "{$coursename} · {$modulename}" : $coursename;
    $btnlabel = get_string('drawer_open_lmnts', 'local_lmnts') . ' — ' . $contextlabel;
    $iconurl = $renderer->image_url('icon', 'local_lmnts')->out(false);

    return $renderer->render_from_template('local_lmnts/navbar_launcher', [
        'courseid' => $courseid,
        'cmid' => $cmid,
        'launchurl' => $launchurl,
        'btnlabel' => $btnlabel,
        'iconurl' => $iconurl,
    ]);
}
