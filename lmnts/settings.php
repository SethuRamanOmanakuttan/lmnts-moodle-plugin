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
 * Admin settings for local_lmnts.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_lmnts', get_string('pluginname', 'local_lmnts'));
    $ADMIN->add('localplugins', $settings);

    $tokenurl = (new moodle_url('/local/lmnts/token.php'))->out(false);
    $settings->add(new admin_setting_heading(
        'local_lmnts/heading',
        get_string('settings_heading', 'local_lmnts'),
        get_string('settings_heading_desc', 'local_lmnts') . '<br><br>' .
        '<a class="btn btn-primary btn-sm" href="' . s($tokenurl) . '">' .
        s(get_string('token_manage_link', 'local_lmnts')) . '</a>'
    ));

    $isconnected = \local_lmnts\lti_helper::is_sync_configured();
    $syncstatushtml = $isconnected
        ? '<span class="badge bg-success text-white">' . s(get_string('sync_status_connected', 'local_lmnts')) . '</span> ' .
          s(get_string('sync_status_connected_desc', 'local_lmnts'))
        : '<span class="badge bg-secondary text-white">' . s(get_string('sync_status_not_connected', 'local_lmnts')) . '</span> ' .
          s(get_string('sync_status_not_connected_desc', 'local_lmnts'));

    $settings->add(new admin_setting_heading(
        'local_lmnts/sync_status',
        get_string('sync_status_heading', 'local_lmnts'),
        $syncstatushtml
    ));

    $settings->add(new admin_setting_configtext(
        'local_lmnts/backend_url',
        get_string('backend_url', 'local_lmnts'),
        get_string('backend_url_desc', 'local_lmnts'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'local_lmnts/frontend_url',
        get_string('frontend_url', 'local_lmnts'),
        get_string('frontend_url_desc', 'local_lmnts'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'local_lmnts/platform_id',
        get_string('platform_id', 'local_lmnts'),
        get_string('platform_id_desc', 'local_lmnts'),
        '',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_lmnts/deployment_id',
        get_string('deployment_id', 'local_lmnts'),
        get_string('deployment_id_desc', 'local_lmnts'),
        '1',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_lmnts/enable_drawer',
        get_string('enable_drawer', 'local_lmnts'),
        get_string('enable_drawer_desc', 'local_lmnts'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_lmnts/enable_activity_stream',
        get_string('enable_activity_stream', 'local_lmnts'),
        get_string('enable_activity_stream_desc', 'local_lmnts'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_lmnts/stream_only_linked_courses',
        get_string('stream_only_linked_courses', 'local_lmnts'),
        get_string('stream_only_linked_courses_desc', 'local_lmnts'),
        1
    ));
}
