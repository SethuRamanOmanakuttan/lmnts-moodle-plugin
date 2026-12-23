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
 * Moodle event observer queueing signed course activity & quiz observations
 * asynchronously via Moodle Adhoc Tasks.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmnts;

use core\event\base;
use core\task\manager as task_manager;
use local_lmnts\task\send_activity_event;

defined('MOODLE_INTERNAL') || die();

/**
 * Observes course module views, completions, quiz attempts, and assignment grades.
 */
class observer {

    /** Cooldown (seconds) between repeated course_module_viewed events per user + module. */
    private const VIEW_COOLDOWN_SECONDS = 300;

    /** Maximum length of activityName accepted by LMNTS backend schema. */
    private const MAX_ACTIVITY_NAME_LENGTH = 300;

    /**
     * Handles subscribed Moodle learning events and queues them asynchronously
     * for delivery to LMNTS as exposure/observations (never verified mastery).
     *
     * @param base $event
     */
    public static function handle_activity_event(base $event): void {
        try {
            if (during_initial_install()) {
                return;
            }
            if (!get_config('local_lmnts', 'enable_activity_stream')) {
                return;
            }
            // Do not queue adhoc tasks if sync is not configured (prevents mdl_task_adhoc bloat).
            if (!lti_helper::is_sync_configured()) {
                return;
            }

            if ($event->eventname === '\mod_assign\event\submission_graded') {
                // On grading events, userid is the grader (teacher); relateduserid is the student.
                // Never fall back to the grader's userid if relateduserid is missing.
                $userid = (int)$event->relateduserid;
            } else {
                $userid = (int)($event->relateduserid ?: $event->userid);
            }
            $courseid = (int)$event->courseid;
            $cmid = (int)$event->contextinstanceid;

            if ($userid <= 0 || isguestuser($userid) || $courseid <= SITEID || $cmid <= 0) {
                return;
            }
            if ($event->contextlevel !== CONTEXT_MODULE) {
                return;
            }

            // Skip unchecked/incomplete completion resets.
            if ($event->eventname === '\core\event\course_module_completion_updated') {
                $other = is_array($event->other) ? $event->other : [];
                if (isset($other['completionstate']) && (int)$other['completionstate'] === 0) {
                    return;
                }
            }

            $modcontext = \context_module::instance($cmid, IGNORE_MISSING);
            if (!$modcontext || !has_capability('local/lmnts:use', $modcontext, $userid)) {
                return;
            }

            // Data minimization: by default only stream courses linked to an LMNTS LTI activity.
            $onlylinked = get_config('local_lmnts', 'stream_only_linked_courses');
            if ($onlylinked === false || (string)$onlylinked !== '0') {
                if (lti_helper::get_course_lti_cmid($courseid) <= 0) {
                    return;
                }
            }

            // Resolve true module name via modinfo (handles core events like completion_updated).
            $modname = self::resolve_modname($event, $courseid, $cmid);
            if ($modname === '' || $modname === 'lti') {
                // Do not echo back launches or completions of LTI itself as exposure.
                return;
            }

            // Throttle high-frequency view events per (userid, cmid) to prevent queue/rate-limit spikes.
            if ($event instanceof \core\event\course_module_viewed) {
                if (!self::acquire_view_cooldown($userid, $cmid)) {
                    return;
                }
            }

            $payload = [
                'userid' => (string)$userid,
                'courseid' => (string)$courseid,
                'cmid' => (string)$cmid,
                'modname' => $modname,
                'eventname' => (string)$event->eventname,
                'timecreated' => (int)$event->timecreated,
            ];

            $enriched = self::enrich_assessment_metadata($event, $modname, $userid, $modcontext, $payload);
            if ($enriched === null) {
                // Skip non-learner events such as instructor quiz previews.
                return;
            }
            $payload = $enriched;

            $task = new send_activity_event();
            $task->set_custom_data($payload);
            task_manager::queue_adhoc_task($task, true);
        } catch (\Throwable $e) {
            // Never disrupt a learner's Moodle action if observation queueing fails.
            debugging('local_lmnts observer failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Resolves the real activity module name (e.g. 'quiz', 'assign', 'page') for a module event.
     *
     * @param base $event
     * @param int $courseid
     * @param int $cmid
     * @return string
     */
    private static function resolve_modname(base $event, int $courseid, int $cmid): string {
        try {
            $modinfo = get_fast_modinfo($courseid);
            if (isset($modinfo->cms[$cmid])) {
                return (string)$modinfo->cms[$cmid]->modname;
            }
        } catch (\Throwable $e) {
            debugging('local_lmnts modname lookup failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        $component = (string)$event->component;
        return str_starts_with($component, 'mod_') ? substr($component, 4) : $component;
    }

    /**
     * Checks and sets a per-(userid, cmid) cooldown for course_module_viewed events.
     *
     * @param int $userid
     * @param int $cmid
     * @return bool True if the event should be sent; false if within cooldown window.
     */
    private static function acquire_view_cooldown(int $userid, int $cmid): bool {
        try {
            $cache = \cache::make('local_lmnts', 'event_cooldown');
            $key = 'v_' . $userid . '_' . $cmid;
            $last = $cache->get($key);
            $now = time();
            if ($last !== false && ($now - (int)$last) < self::VIEW_COOLDOWN_SECONDS) {
                return false;
            }
            $cache->set($key, $now);
        } catch (\Throwable $e) {
            // Fail open if cache is unavailable.
        }
        return true;
    }

    /**
     * Best-effort enrichment for quiz attempts and graded assignments.
     * Returns null when the event should be skipped (e.g., instructor quiz preview).
     *
     * @param base $event
     * @param string $modname
     * @param int $userid
     * @param \context_module $modcontext
     * @param array $payload
     * @return array|null
     */
    private static function enrich_assessment_metadata(
        base $event,
        string $modname,
        int $userid,
        \context_module $modcontext,
        array $payload
    ): ?array {
        global $DB;

        try {
            if ($modname === 'quiz' && $event->eventname === '\mod_quiz\event\attempt_submitted') {
                $attemptid = (int)$event->objectid;
                if ($attemptid > 0) {
                    $attempt = $DB->get_record(
                        'quiz_attempts',
                        ['id' => $attemptid],
                        'id, quiz, userid, preview, attempt, sumgrades'
                    );
                    if ($attempt) {
                        if (!empty($attempt->preview) || (int)$attempt->userid !== $userid) {
                            return null;
                        }
                        $quiz = $DB->get_record('quiz', ['id' => $attempt->quiz], 'id, name, sumgrades');
                        $payload['attemptId'] = (string)$attempt->id;
                        $payload['attemptNumber'] = (int)$attempt->attempt;
                        if ($quiz) {
                            $name = format_string($quiz->name, true, ['context' => $modcontext, 'escape' => false]);
                            $payload['activityName'] = \core_text::substr($name, 0, self::MAX_ACTIVITY_NAME_LENGTH);
                            $max = (float)$quiz->sumgrades;
                            if ($attempt->sumgrades !== null && $max > 0) {
                                $raw = (float)$attempt->sumgrades;
                                $payload['scoreRaw'] = round($raw, 2);
                                $payload['scoreMax'] = round($max, 2);
                                $payload['scorePercent'] = round(max(0.0, min(100.0, ($raw / $max) * 100.0)), 1);
                            }
                        }
                    }
                }
            } elseif ($modname === 'assign') {
                $cm = get_coursemodule_from_id('assign', (int)$event->contextinstanceid, (int)$event->courseid);
                if ($cm) {
                    $assign = $DB->get_record('assign', ['id' => $cm->instance], 'id, name, grade');
                    if ($assign) {
                        $name = format_string($assign->name, true, ['context' => $modcontext, 'escape' => false]);
                        $payload['activityName'] = \core_text::substr($name, 0, self::MAX_ACTIVITY_NAME_LENGTH);
                        if ($event->eventname === '\mod_assign\event\submission_graded' && (int)$event->objectid > 0) {
                            $grade = $DB->get_record(
                                'assign_grades',
                                ['id' => (int)$event->objectid],
                                'id, grade, attemptnumber'
                            );
                            $max = (float)$assign->grade;
                            if ($grade && $grade->grade !== null && (float)$grade->grade >= 0 && $max > 0) {
                                $raw = (float)$grade->grade;
                                $payload['attemptId'] = 'assign-grade-' . (string)$grade->id;
                                $payload['attemptNumber'] = (int)$grade->attemptnumber + 1;
                                $payload['scoreRaw'] = round($raw, 2);
                                $payload['scoreMax'] = round($max, 2);
                                $payload['scorePercent'] = round(max(0.0, min(100.0, ($raw / $max) * 100.0)), 1);
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            debugging('local_lmnts assessment enrichment skipped: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        return $payload;
    }
}
