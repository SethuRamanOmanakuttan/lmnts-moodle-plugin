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
    global $PAGE, $DB;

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
    $coursename = format_string($course->fullname, true, ['context' => $PAGE->context, 'escape' => false]);
    $modulename = '';
    $cmid = 0;
    $cm = $PAGE->cm;
    if (!empty($cm)) {
        $cmid = (int)$cm->id;
        $modulename = format_string($cm->name, true, ['context' => $PAGE->context, 'escape' => false]);
    }

    // Prefer launching via this course's LMNTS LTI activity (SSO + course context),
    // falling back to the configured LMNTS web app URL if none is placed yet.
    $launchurl = trim((string)get_config('local_lmnts', 'frontend_url'));
    if ($launchurl === '' || !preg_match('#^https?://#i', $launchurl)) {
        $launchurl = 'http://localhost:3000';
    }
    try {
        $ltirecords = $DB->get_records_sql(
            "SELECT cm.id
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module AND m.name = 'lti'
               JOIN {course_sections} cs ON cs.id = cm.section AND cs.visible = 1
               JOIN {lti} l ON l.id = cm.instance
               LEFT JOIN {lti_types} t ON t.id = l.typeid
              WHERE cm.course = :courseid
                AND cm.visible = 1
                AND cm.deletioninprogress = 0
                AND (
                    LOWER(l.name) LIKE :lmnts1
                    OR LOWER(t.name) LIKE :lmnts2
                    OR LOWER(t.baseurl) LIKE :lmnts3
                    OR LOWER(l.toolurl) LIKE :lmnts4
                )
              ORDER BY cm.id DESC",
            [
                'courseid' => $courseid,
                'lmnts1' => '%lmnts%',
                'lmnts2' => '%lmnts%',
                'lmnts3' => '%/api/v1/lti%',
                'lmnts4' => '%/api/v1/lti%',
            ],
            0,
            5
        );
        if (!empty($ltirecords)) {
            $modinfo = get_fast_modinfo($courseid);
            foreach ($ltirecords as $ltirecord) {
                $lticmid = (int)$ltirecord->id;
                if ($lticmid > 0 && isset($modinfo->cms[$lticmid]) && $modinfo->cms[$lticmid]->uservisible) {
                    $launchurl = (new \moodle_url('/mod/lti/launch.php', ['id' => $lticmid]))->out(false);
                    break;
                }
            }
        }
    } catch (\Throwable $e) {
        debugging('local_lmnts course LTI lookup failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }

    $contextlabel = $modulename !== '' ? "{$coursename} · {$modulename}" : $coursename;

    $btnlabel = s(get_string('drawer_open_lmnts', 'local_lmnts') . ' — ' . $contextlabel);
    $safeurl = s($launchurl);
    $iconurl = s($renderer->image_url('icon', 'local_lmnts')->out(false));

    return <<<HTML
<div class="local-lmnts-nav-item d-flex align-items-center" data-courseid="{$courseid}" data-cmid="{$cmid}">
  <a class="local-lmnts-nav-btn" href="{$safeurl}" target="_blank" rel="noopener noreferrer" aria-label="{$btnlabel}" title="{$btnlabel}">
    <img src="{$iconurl}" alt="LMNTS" width="28" height="28" />
  </a>
</div>
HTML;
}
