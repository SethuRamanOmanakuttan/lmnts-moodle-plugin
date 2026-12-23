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
 * English language strings for local_lmnts.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'LMNTS Learning Companion';

// Capabilities.
$string['lmnts:use'] = 'Use the LMNTS course launcher and activity sync';
$string['lmnts:recordevidence'] = 'Record LMNTS competency evidence via web service';

// Caches.
$string['cachedef_course_lti'] = 'LMNTS course LTI activity lookup cache';
$string['cachedef_event_cooldown'] = 'LMNTS activity view event cooldown cache';
$string['cachedef_circuit_breaker'] = 'LMNTS outbound webhook circuit breaker state';

// Settings.
$string['settings_heading'] = 'LMNTS Connection Settings';
$string['settings_heading_desc'] = 'Connect this Moodle site to LMNTS for the course navbar launcher, concept-level exposure streaming, and competency evidence.';
$string['backend_url'] = 'LMNTS Backend URL';
$string['backend_url_desc'] = 'Populated automatically when you connect this Moodle site in LMNTS. Override only if Moodle reaches LMNTS through a custom or internal URL (e.g. https://api.lmnts.io).';
$string['frontend_url'] = 'LMNTS Web App URL';
$string['frontend_url_desc'] = 'Populated automatically when you connect this Moodle site in LMNTS (e.g. https://lmnts.io).';
$string['platform_id'] = 'LMNTS Platform ID';
$string['platform_id_desc'] = 'Populated automatically when you connect this Moodle site in LMNTS (UUID in LMNTS lti_platforms).';
$string['deployment_id'] = 'LTI Deployment ID';
$string['deployment_id_desc'] = 'LTI 1.3 deployment ID for this Moodle site (typically 1).';
$string['sync_status_heading'] = 'Activity Sync Status';
$string['sync_status_connected'] = 'Connected';
$string['sync_status_connected_desc'] = 'A per-site webhook signing key is provisioned and managed automatically by LMNTS.';
$string['sync_status_not_connected'] = 'Not connected';
$string['sync_status_not_connected_desc'] = 'Generate a sync token above and connect this Moodle site in LMNTS Scope Studio. The signing key and URLs will be configured automatically.';
$string['enable_drawer'] = 'Show LMNTS launcher in top navbar on course pages';
$string['enable_drawer_desc'] = 'Displays the LMNTS quick-launch icon in Moodle\'s top navigation bar on course and module pages for users with the local/lmnts:use capability.';
$string['enable_activity_stream'] = 'Stream course activity exposure to LMNTS';
$string['enable_activity_stream_desc'] = 'Sends signed course module view and submission events to LMNTS as exposure (never verified mastery).';
$string['stream_only_linked_courses'] = 'Only stream courses linked to LMNTS';
$string['stream_only_linked_courses_desc'] = 'Recommended for GDPR data minimization: only transmit activity observations from courses that contain a visible LMNTS LTI activity.';

// Competency evidence descriptions.
$string['evidence_exposed'] = 'LMNTS recorded learning exposure for this concept ({$a}).';
$string['evidence_verified'] = 'LMNTS verified concept understanding via graded assessment ({$a}).';

// Launcher UI.
$string['drawer_open_lmnts'] = 'Open in LMNTS';

// Errors & task messages.
$string['competenciesdisabled'] = 'Moodle competencies are currently disabled on this site.';
$string['event_delivery_retry'] = 'Temporary failure delivering LMNTS activity event ({$a}); scheduled for automatic retry.';

// Show-once Web Service token management.
$string['token_manage_link'] = 'Manage LMNTS Sync Token';
$string['token_page_title'] = 'LMNTS Sync Token';
$string['token_back_to_settings'] = 'Back to LMNTS settings';
$string['token_card_heading'] = 'LMNTS Plugin Service Token';
$string['token_card_desc'] = 'Generate a dedicated Web Service token scoped strictly to LMNTS Plugin Service, then paste it into LMNTS under Scope Studio -> New class -> Import from Moodle.';
$string['token_none_active'] = 'No active LMNTS sync token exists yet.';
$string['token_status_active'] = 'Active';
$string['token_copy_btn'] = 'Copy token';
$string['token_copied_notice'] = 'Token copied to clipboard.';
$string['token_generate_btn'] = 'Generate Sync Token';
$string['token_rotate_btn'] = 'Rotate Token';
$string['token_rotate_confirm_title'] = 'Rotate LMNTS sync token?';
$string['token_rotate_confirm_body'] = 'Rotating immediately invalidates the current token. You will need to paste the new token into LMNTS Scope Studio before course sync and competency updates can resume.';
$string['token_revoke_btn'] = 'Revoke Token';
$string['token_revoke_confirm_title'] = 'Revoke LMNTS sync token?';
$string['token_revoke_confirm_body'] = 'Revoking immediately disconnects LMNTS from this Moodle site and stops outbound activity streaming.';
$string['token_generated_notice'] = 'Sync token generated. Copy it now — it will not be shown in full again.';
$string['token_revoked_notice'] = 'Sync token revoked and outbound activity streaming disabled. LMNTS can no longer access this Moodle site via Web Services.';
$string['token_show_once_warn'] = 'Copy this token now. For security, it will be masked once you leave this page:';
$string['token_ws_disabled_warn'] = 'Moodle Web Services or the REST protocol is currently disabled. Enable both under Site administration -> Server -> Web services for LMNTS course import to work.';
$string['token_service_missing'] = 'LMNTS Plugin Service is not registered yet. Run Site administration -> Notifications to complete plugin installation.';
$string['token_action_failed'] = 'We could not update the LMNTS sync token right now. Please try again.';

// Privacy API metadata.
$string['privacy:metadata:lmnts_saas'] = 'To provide concept-level learning guidance and track course exposure, local_lmnts transmits minimal activity metadata to the configured LMNTS service.';
$string['privacy:metadata:lmnts_saas:userid'] = 'The internal Moodle user ID (matched against the user\'s LTI identity; email is not transmitted).';
$string['privacy:metadata:lmnts_saas:courseid'] = 'The Moodle course ID where the activity occurred.';
$string['privacy:metadata:lmnts_saas:cmid'] = 'The Moodle course module ID viewed or completed.';
$string['privacy:metadata:lmnts_saas:modname'] = 'The Moodle activity module type (e.g. page, quiz, assign).';
$string['privacy:metadata:lmnts_saas:activityname'] = 'The title of the quiz or assignment submitted or graded.';
$string['privacy:metadata:lmnts_saas:eventname'] = 'The type of Moodle learning activity (e.g. module viewed or quiz submitted).';
$string['privacy:metadata:lmnts_saas:timecreated'] = 'The timestamp when the activity occurred.';
$string['privacy:metadata:lmnts_saas:score'] = 'Numeric quiz or assignment score and percentage sent as a non-mastery learning observation.';
$string['privacy:metadata:lmnts_saas:attempt'] = 'The internal quiz or assignment attempt identifier and attempt number used to deduplicate observations.';
