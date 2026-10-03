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

namespace local_slxdhelpdesk\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Privacy provider for local_slxdhelpdesk.
 *
 * The requests are sent to an external Zammad server and Moodle keeps no copy (the rate limit only
 * keeps hashed keys in a cache for one hour), so there is nothing to export or delete in Moodle:
 * those requests must be handled in Zammad.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link('zammad', [
            'name' => 'privacy:metadata:zammad:name',
            'email' => 'privacy:metadata:zammad:email',
            'userid' => 'privacy:metadata:zammad:userid',
            'username' => 'privacy:metadata:zammad:username',
            'profileurl' => 'privacy:metadata:zammad:profileurl',
            'pageurl' => 'privacy:metadata:zammad:pageurl',
            'course' => 'privacy:metadata:zammad:course',
            'useragent' => 'privacy:metadata:zammad:useragent',
            'description' => 'privacy:metadata:zammad:description',
            'attachment' => 'privacy:metadata:zammad:attachment',
        ], 'privacy:metadata:zammad');
        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        return new contextlist();
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
    }
}
