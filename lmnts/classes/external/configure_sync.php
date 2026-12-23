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
 * External web service allowing LMNTS to provision or clear this Moodle site's
 * per-platform webhook signing secret and sync identifiers automatically during
 * Connect / Disconnect.
 *
 * Strictly gated by `moodle/site:config` in the system context. Never echoes
 * the webhook secret back in its response.
 *
 * @package    local_lmnts
 * @copyright  2026 LMNTS
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_lmnts\external;

use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use invalid_parameter_exception;
use local_lmnts\lti_helper;

defined('MOODLE_INTERNAL') || die();

/**
 * Provisions or clears per-platform webhook sync configuration on Moodle.
 */
class configure_sync extends external_api {

    /**
     * Define parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'webhooksecret' => new external_value(PARAM_RAW, 'Per-platform HMAC webhook secret (empty string clears it)'),
            'platformid' => new external_value(PARAM_ALPHANUMEXT, 'LMNTS platform UUID', VALUE_DEFAULT, ''),
            'deploymentid' => new external_value(PARAM_TEXT, 'LTI deployment ID', VALUE_DEFAULT, ''),
            'backendurl' => new external_value(PARAM_URL, 'Optional LMNTS backend URL', VALUE_DEFAULT, ''),
            'frontendurl' => new external_value(PARAM_URL, 'Optional LMNTS web app URL', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Validate a URL before saving to plugin config (http/https only, no embedded credentials).
     *
     * @param string $url
     * @param string $field
     * @return string
     */
    private static function validate_http_url(string $url, string $field): string {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }
        $validated = lti_helper::validate_http_url($trimmed);
        if ($validated === null) {
            throw new invalid_parameter_exception("{$field} must be a valid http(s) URL without embedded credentials.");
        }
        return $validated;
    }

    /**
     * Apply sync configuration.
     *
     * @param string $webhooksecret
     * @param string $platformid
     * @param string $deploymentid
     * @param string $backendurl
     * @param string $frontendurl
     * @return array
     */
    public static function execute(
        string $webhooksecret,
        string $platformid = '',
        string $deploymentid = '',
        string $backendurl = '',
        string $frontendurl = ''
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'webhooksecret' => $webhooksecret,
            'platformid' => $platformid,
            'deploymentid' => $deploymentid,
            'backendurl' => $backendurl,
            'frontendurl' => $frontendurl,
        ]);

        $context = context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);

        $secret = trim((string)$params['webhooksecret']);
        if ($secret !== '') {
            if (strlen($secret) < 32 || strlen($secret) > 256 || preg_match('/\s/', $secret)) {
                throw new invalid_parameter_exception('webhooksecret must be 32-256 non-whitespace characters.');
            }
        }

        $cleanplatform = trim((string)$params['platformid']);
        if ($cleanplatform !== '' && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $cleanplatform)) {
            throw new invalid_parameter_exception('platformid must be a valid UUID.');
        }

        $cleandeployment = trim((string)$params['deploymentid']);
        if (strlen($cleandeployment) > 64) {
            throw new invalid_parameter_exception('deploymentid is too long.');
        }

        $cleanbackend = self::validate_http_url((string)$params['backendurl'], 'backendurl');
        $cleanfrontend = self::validate_http_url((string)$params['frontendurl'], 'frontendurl');

        // Always update webhook_secret (empty string revokes/clears it on disconnect).
        set_config('webhook_secret', $secret, 'local_lmnts');

        if ($secret === '' && $cleanplatform === '' && $cleanbackend === '' && $cleanfrontend === '') {
            // Full disconnect: clear stale sync identifiers and URLs.
            set_config('platform_id', '', 'local_lmnts');
            set_config('backend_url', '', 'local_lmnts');
            set_config('frontend_url', '', 'local_lmnts');
        } else {
            if ($cleanplatform !== '') {
                set_config('platform_id', $cleanplatform, 'local_lmnts');
            }
            if ($cleandeployment !== '') {
                set_config('deployment_id', $cleandeployment, 'local_lmnts');
            }
            if ($cleanbackend !== '') {
                set_config('backend_url', $cleanbackend, 'local_lmnts');
            }
            if ($cleanfrontend !== '') {
                set_config('frontend_url', $cleanfrontend, 'local_lmnts');
            }
        }

        return [
            'configured' => $secret !== '',
            'platformid' => (string)get_config('local_lmnts', 'platform_id'),
            'deploymentid' => (string)get_config('local_lmnts', 'deployment_id'),
        ];
    }

    /**
     * Define return structure (never returns the secret).
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'configured' => new external_value(PARAM_BOOL, 'Whether a webhook signing secret is now active'),
            'platformid' => new external_value(PARAM_TEXT, 'Configured LMNTS platform ID'),
            'deploymentid' => new external_value(PARAM_TEXT, 'Configured LTI deployment ID'),
        ]);
    }
}
