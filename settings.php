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
 * Admin settings of local_slxdhelpdesk.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use local_slxdhelpdesk\local\config;

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category(
        'local_slxdhelpdesk_category',
        get_string('pluginname', 'local_slxdhelpdesk')
    ));

    $settings = new admin_settingpage('local_slxdhelpdesk', get_string('settings', 'local_slxdhelpdesk'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            'local_slxdhelpdesk/intro',
            '',
            get_string('settings_intro', 'local_slxdhelpdesk', [
                'formurl' => (new moodle_url('/local/slxdhelpdesk/index.php'))->out(false),
                'testurl' => (new moodle_url('/local/slxdhelpdesk/testconnection.php'))->out(false),
            ])
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_slxdhelpdesk/enabled',
            get_string('enabled', 'local_slxdhelpdesk'),
            get_string('enabled_desc', 'local_slxdhelpdesk'),
            0
        ));

        $settings->add(new admin_setting_heading(
            'local_slxdhelpdesk/connection',
            get_string('connection', 'local_slxdhelpdesk'),
            ''
        ));
        $settings->add(new admin_setting_configtext(
            'local_slxdhelpdesk/zammadurl',
            get_string('zammadurl', 'local_slxdhelpdesk'),
            get_string('zammadurl_desc', 'local_slxdhelpdesk'),
            '',
            PARAM_URL,
            60
        ));
        $settings->add(new admin_setting_configpasswordunmask(
            'local_slxdhelpdesk/token',
            get_string('token', 'local_slxdhelpdesk'),
            get_string('token_desc', 'local_slxdhelpdesk'),
            ''
        ));
        $settings->add(new admin_setting_configpasswordunmask(
            'local_slxdhelpdesk/statstoken',
            get_string('statstoken', 'local_slxdhelpdesk'),
            get_string('statstoken_desc', 'local_slxdhelpdesk'),
            ''
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_slxdhelpdesk/verifytls',
            get_string('verifytls', 'local_slxdhelpdesk'),
            get_string('verifytls_desc', 'local_slxdhelpdesk'),
            1
        ));

        $settings->add(new admin_setting_heading(
            'local_slxdhelpdesk/tickets',
            get_string('tickets', 'local_slxdhelpdesk'),
            ''
        ));
        $settings->add(new admin_setting_configtext(
            'local_slxdhelpdesk/group',
            get_string('group', 'local_slxdhelpdesk'),
            get_string('group_desc', 'local_slxdhelpdesk'),
            config::DEFAULT_GROUP,
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_slxdhelpdesk/attribute',
            get_string('attribute', 'local_slxdhelpdesk'),
            get_string('attribute_desc', 'local_slxdhelpdesk'),
            config::DEFAULT_ATTRIBUTE,
            PARAM_ALPHANUMEXT
        ));
        $settings->add(new admin_setting_configtextarea(
            'local_slxdhelpdesk/querytypes',
            get_string('querytypes', 'local_slxdhelpdesk'),
            get_string('querytypes_desc', 'local_slxdhelpdesk'),
            config::DEFAULT_QUERYTYPES,
            PARAM_RAW,
            60,
            6
        ));
        $settings->add(new admin_setting_configselect(
            'local_slxdhelpdesk/maxbytes',
            get_string('maxbytes', 'local_slxdhelpdesk'),
            get_string('maxbytes_desc', 'local_slxdhelpdesk'),
            config::DEFAULT_MAXBYTES,
            get_max_upload_sizes($CFG->maxbytes, 0, 0, config::DEFAULT_MAXBYTES)
        ));

        $settings->add(new admin_setting_heading(
            'local_slxdhelpdesk/antispam',
            get_string('antispam', 'local_slxdhelpdesk'),
            get_string('antispam_desc', 'local_slxdhelpdesk')
        ));
        $settings->add(new admin_setting_configtext(
            'local_slxdhelpdesk/ratelimit',
            get_string('ratelimit', 'local_slxdhelpdesk'),
            get_string('ratelimit_desc', 'local_slxdhelpdesk'),
            config::DEFAULT_RATELIMIT,
            PARAM_INT
        ));
        $settings->add(new admin_setting_configtext(
            'local_slxdhelpdesk/mintime',
            get_string('mintime', 'local_slxdhelpdesk'),
            get_string('mintime_desc', 'local_slxdhelpdesk'),
            config::DEFAULT_MINTIME,
            PARAM_INT
        ));
    }
    $ADMIN->add('local_slxdhelpdesk_category', $settings);
    $ADMIN->add('local_slxdhelpdesk_category', new admin_externalpage(
        'local_slxdhelpdesk_testconnection',
        get_string('testconnection', 'local_slxdhelpdesk'),
        new moodle_url('/local/slxdhelpdesk/testconnection.php')
    ));
}
