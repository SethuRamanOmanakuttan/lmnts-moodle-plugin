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
 * Show-once Generate / Rotate / Revoke Web Service token page for local_lmnts.
 *
 * Scoped strictly to `local_lmnts_service`, gated by `moodle/site:config` and
 * `sesskey` CSRF validation. Uses Post/Redirect/Get with a one-time session flash
 * so newly generated tokens are displayed once and browser refreshes never
 * accidentally re-rotate the active token.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

// Never allow browsers or proxies to cache the token management page.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$pageurl = new moodle_url('/local/lmnts/token.php');
$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('token_page_title', 'local_lmnts'));
$PAGE->set_heading(get_string('token_page_title', 'local_lmnts'));

$service = $DB->get_record('external_services', ['shortname' => 'local_lmnts_service']);

$action = optional_param('action', '', PARAM_ALPHA);

if ($service && $_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['generate', 'rotate', 'revoke'], true)) {
    require_sesskey();

    $transaction = null;
    $redirectmsg = null;
    $redirecttype = \core\output\notification::NOTIFY_SUCCESS;

    try {
        $transaction = $DB->start_delegated_transaction();

        // Collect existing permanent tokens so we can emit Moodle's standard audit events on deletion.
        $oldtokens = $DB->get_records('external_tokens', [
            'externalserviceid' => $service->id,
            'tokentype' => EXTERNAL_TOKEN_PERMANENT,
        ]);

        if ($action === 'revoke') {
            $DB->delete_records('external_tokens', [
                'externalserviceid' => $service->id,
                'tokentype' => EXTERNAL_TOKEN_PERMANENT,
            ]);
            $DB->delete_records('external_services_users', [
                'externalserviceid' => $service->id,
            ]);
            // Also clear the webhook signing secret so outbound activity streaming stops immediately.
            set_config('webhook_secret', '', 'local_lmnts');
            $transaction->allow_commit();

            foreach ($oldtokens as $oldtoken) {
                $event = \core\event\webservice_token_deleted::create([
                    'objectid' => $oldtoken->id,
                    'context' => $context,
                    'relateduserid' => $oldtoken->userid,
                ]);
                $event->add_record_snapshot('external_tokens', $oldtoken);
                $event->trigger();
            }

            unset($SESSION->local_lmnts_new_token);
            $redirectmsg = get_string('token_revoked_notice', 'local_lmnts');
        } elseif ($action === 'generate' || $action === 'rotate') {
            // Atomically replace any previous permanent token and authorized user for this service.
            $DB->delete_records('external_tokens', [
                'externalserviceid' => $service->id,
                'tokentype' => EXTERNAL_TOKEN_PERMANENT,
            ]);
            $DB->delete_records('external_services_users', [
                'externalserviceid' => $service->id,
            ]);
            $DB->insert_record('external_services_users', (object)[
                'externalserviceid' => $service->id,
                'userid' => $USER->id,
                'iprestriction' => null,
                'validuntil' => null,
                'timecreated' => time(),
            ]);
            $generatedtoken = \core_external\util::generate_token(
                EXTERNAL_TOKEN_PERMANENT,
                $service,
                $USER->id,
                $context
            );
            $transaction->allow_commit();

            foreach ($oldtokens as $oldtoken) {
                $event = \core\event\webservice_token_deleted::create([
                    'objectid' => $oldtoken->id,
                    'context' => $context,
                    'relateduserid' => $oldtoken->userid,
                ]);
                $event->add_record_snapshot('external_tokens', $oldtoken);
                $event->trigger();
            }

            // Store in session flash for one-time display after PRG redirect.
            $SESSION->local_lmnts_new_token = $generatedtoken;
            $redirectmsg = get_string('token_generated_notice', 'local_lmnts');
        }
    } catch (\Throwable $e) {
        if ($transaction !== null && !$transaction->is_disposed()) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $ignored) {
                // Rollback re-throws $e; handled below.
            }
        }
        debugging('local_lmnts token action failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        $redirectmsg = get_string('token_action_failed', 'local_lmnts');
        $redirecttype = \core\output\notification::NOTIFY_ERROR;
    }

    redirect($pageurl, $redirectmsg, null, $redirecttype);
}

// Consume one-time flash token immediately so reloading never shows it again.
$newtoken = null;
if (!empty($SESSION->local_lmnts_new_token)) {
    $newtoken = (string)$SESSION->local_lmnts_new_token;
    unset($SESSION->local_lmnts_new_token);
}

$existing = null;
if ($service) {
    $now = time();
    $existinglist = $DB->get_records_select(
        'external_tokens',
        'externalserviceid = :serviceid AND tokentype = :tokentype AND (validuntil = 0 OR validuntil IS NULL OR validuntil > :now)',
        [
            'serviceid' => $service->id,
            'tokentype' => EXTERNAL_TOKEN_PERMANENT,
            'now' => $now,
        ],
        'timecreated DESC',
        '*',
        0,
        1
    );
    $existing = $existinglist ? reset($existinglist) : null;
}

$wsenabled = !empty($CFG->enablewebservices);
$protocols = array_filter(array_map('trim', explode(',', (string)($CFG->webserviceprotocols ?? ''))));
$restenabled = in_array('rest', $protocols, true);

echo $OUTPUT->header();

if (!$wsenabled || !$restenabled) {
    echo $OUTPUT->notification(get_string('token_ws_disabled_warn', 'local_lmnts'), \core\output\notification::NOTIFY_WARNING);
}

if (!$service) {
    echo $OUTPUT->notification(get_string('token_service_missing', 'local_lmnts'), \core\output\notification::NOTIFY_ERROR);
    echo $OUTPUT->footer();
    exit;
}

$masked = '';
$created = '';
if ($existing) {
    $toklen = strlen((string)$existing->token);
    $masked = $toklen > 4
        ? '••••••••••••' . substr($existing->token, -4)
        : '••••••••••••';
    $created = userdate((int)$existing->timecreated);
}

$templatecontext = [
    'backurl' => (new moodle_url('/admin/settings.php', ['section' => 'local_lmnts']))->out(false),
    'actionurl' => $pageurl->out(false),
    'sesskey' => sesskey(),
    'hasnewtoken' => $newtoken !== null,
    'newtoken' => $newtoken ?? '',
    'hasexisting' => $existing !== null,
    'maskedtoken' => $masked,
    'createddate' => $created,
];

echo $OUTPUT->render_from_template('local_lmnts/token_manager', $templatecontext);
echo $OUTPUT->footer();
