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
 * Administration page that checks the connection to Zammad with the configured URL and token.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_slxdhelpdesk\local\api_exception;
use local_slxdhelpdesk\local\zammad_client;

admin_externalpage_setup('local_slxdhelpdesk_testconnection');

$result = ['settingsurl' => (new moodle_url('/admin/settings.php', ['section' => 'local_slxdhelpdesk']))->out(false)];
try {
    $result['login'] = zammad_client::from_config()->test_connection();
    $result['success'] = true;
} catch (api_exception $e) {
    $result['success'] = false;
    $result['message'] = get_string('testconnection_failed', 'local_slxdhelpdesk', [
        'stage' => $e->stage,
        'status' => $e->status,
    ]);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('testconnection', 'local_slxdhelpdesk'));
echo $OUTPUT->render_from_template('local_slxdhelpdesk/testconnection', $result);
echo $OUTPUT->footer();
