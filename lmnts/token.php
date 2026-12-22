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
 * `sesskey` CSRF validation. Newly generated tokens are displayed once and
 * masked on every subsequent page load.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/externallib.php');

require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

// Never allow browsers or proxies to cache the token management page.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$PAGE->set_url(new moodle_url('/local/lmnts/token.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('token_page_title', 'local_lmnts'));
$PAGE->set_heading(get_string('token_page_title', 'local_lmnts'));

$service = $DB->get_record('external_services', ['shortname' => 'local_lmnts_service']);

$action = optional_param('action', '', PARAM_ALPHA);
$newtoken = null;
$notice = null;
$errornotice = null;

if ($service && $_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['generate', 'rotate', 'revoke'], true)) {
    require_sesskey();

    try {
        if ($action === 'revoke') {
            $DB->delete_records('external_tokens', [
                'externalserviceid' => $service->id,
                'tokentype' => EXTERNAL_TOKEN_PERMANENT,
            ]);
            $DB->delete_records('external_services_users', [
                'externalserviceid' => $service->id,
            ]);
            $notice = get_string('token_revoked_notice', 'local_lmnts');
        } else if ($action === 'generate' || $action === 'rotate') {
            // Rotate replaces any previous permanent token for this service atomically.
            $DB->delete_records('external_tokens', [
                'externalserviceid' => $service->id,
                'tokentype' => EXTERNAL_TOKEN_PERMANENT,
            ]);
            // Service uses restrictedusers = 1: authorize only this site admin explicitly.
            if (!$DB->record_exists('external_services_users', [
                'externalserviceid' => $service->id,
                'userid' => $USER->id,
            ])) {
                $DB->insert_record('external_services_users', (object)[
                    'externalserviceid' => $service->id,
                    'userid' => $USER->id,
                    'iprestriction' => null,
                    'validuntil' => null,
                    'timecreated' => time(),
                ]);
            }
            $newtoken = \core_external\util::generate_token(
                EXTERNAL_TOKEN_PERMANENT,
                $service,
                $USER->id,
                $context
            );
            $notice = get_string('token_generated_notice', 'local_lmnts');
        }
    } catch (\Throwable $e) {
        debugging('local_lmnts token action failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        $errornotice = get_string('token_action_failed', 'local_lmnts');
    }
}

$existinglist = $service
    ? $DB->get_records('external_tokens', [
        'externalserviceid' => $service->id,
        'tokentype' => EXTERNAL_TOKEN_PERMANENT,
    ], 'timecreated DESC', '*', 0, 1)
    : [];
$existing = $existinglist ? reset($existinglist) : null;

$wsenabled = !empty($CFG->enablewebservices);
$protocols = array_filter(array_map('trim', explode(',', (string)($CFG->webserviceprotocols ?? ''))));
$restenabled = in_array('rest', $protocols, true);

echo $OUTPUT->header();

$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'local_lmnts']);
echo html_writer::div(
    html_writer::link($settingsurl, '&larr; ' . get_string('token_back_to_settings', 'local_lmnts')),
    'mb-3'
);

if (!$wsenabled || !$restenabled) {
    echo $OUTPUT->notification(get_string('token_ws_disabled_warn', 'local_lmnts'), \core\output\notification::NOTIFY_WARNING);
}

if (!$service) {
    echo $OUTPUT->notification(get_string('token_service_missing', 'local_lmnts'), \core\output\notification::NOTIFY_ERROR);
    echo $OUTPUT->footer();
    exit;
}

if ($errornotice !== null) {
    echo $OUTPUT->notification($errornotice, \core\output\notification::NOTIFY_ERROR);
}

if ($notice !== null) {
    echo $OUTPUT->notification($notice, \core\output\notification::NOTIFY_SUCCESS);
}

if ($newtoken !== null) {
    $safetoken = s($newtoken);
    $copywarn = s(get_string('token_show_once_warn', 'local_lmnts'));
    echo <<<HTML
<div class="alert alert-info" style="max-width:680px;">
  <p class="mb-2"><strong>{$copywarn}</strong></p>
  <div class="input-group">
    <input id="local-lmnts-new-token" type="text" class="form-control font-monospace" value="{$safetoken}" readonly>
    <button id="local-lmnts-copy-btn" type="button" class="btn btn-primary">
      Copy token
    </button>
  </div>
</div>
HTML;
    $PAGE->requires->js_init_code(
        "var btn = document.getElementById('local-lmnts-copy-btn');" .
        "if (btn) { btn.addEventListener('click', function() {" .
        "  var el = document.getElementById('local-lmnts-new-token');" .
        "  if (!el) return;" .
        "  if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(el.value); }" .
        "  else { el.select(); document.execCommand('copy'); }" .
        "  btn.textContent = 'Copied!';" .
        "}); }"
    );
}

echo '<div class="card" style="max-width:680px;"><div class="card-body">';
echo html_writer::tag('h4', get_string('token_card_heading', 'local_lmnts'), ['class' => 'card-title']);
echo html_writer::tag('p', get_string('token_card_desc', 'local_lmnts'), ['class' => 'text-muted']);

$sesskey = sesskey();
$actionurl = (new moodle_url('/local/lmnts/token.php'))->out(false);

if ($existing) {
    $toklen = strlen((string)$existing->token);
    $masked = $toklen > 8
        ? substr($existing->token, 0, 4) . '••••••••••••' . substr($existing->token, -4)
        : '••••••••••••';
    $created = userdate((int)$existing->timecreated);
    echo html_writer::div(
        '<span class="badge bg-success text-white me-2">Active</span> ' .
        '<code>' . s($masked) . '</code> ' .
        '<span class="text-muted ms-2">(' . s($created) . ')</span>',
        'mb-3'
    );

    echo '<div class="d-flex gap-2">';
    echo '<form method="post" action="' . s($actionurl) . '" class="me-2">'
        . '<input type="hidden" name="sesskey" value="' . s($sesskey) . '">'
        . '<input type="hidden" name="action" value="rotate">'
        . '<button type="submit" class="btn btn-secondary">' . s(get_string('token_rotate_btn', 'local_lmnts')) . '</button>'
        . '</form>';

    echo '<form method="post" action="' . s($actionurl) . '">'
        . '<input type="hidden" name="sesskey" value="' . s($sesskey) . '">'
        . '<input type="hidden" name="action" value="revoke">'
        . '<button type="submit" class="btn btn-outline-danger">' . s(get_string('token_revoke_btn', 'local_lmnts')) . '</button>'
        . '</form>';
    echo '</div>';
} else {
    echo html_writer::tag('p', get_string('token_none_active', 'local_lmnts'), ['class' => 'mb-3']);
    echo '<form method="post" action="' . s($actionurl) . '">'
        . '<input type="hidden" name="sesskey" value="' . s($sesskey) . '">'
        . '<input type="hidden" name="action" value="generate">'
        . '<button type="submit" class="btn btn-primary">' . s(get_string('token_generate_btn', 'local_lmnts')) . '</button>'
        . '</form>';
}

echo '</div></div>';
echo $OUTPUT->footer();
