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

namespace local_slxdhelpdesk\event;

/**
 * A support ticket could not be created in Zammad.
 *
 * @property-read array $other {
 *      - string stage: step that failed ('connection', 'customer' or 'ticket').
 *      - int status: HTTP status of the response (0 if Zammad could not be reached).
 * }
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ticket_failed extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    #[\Override]
    public static function get_name() {
        return get_string('event_ticket_failed', 'local_slxdhelpdesk');
    }

    #[\Override]
    public function get_description() {
        return "A support ticket could not be created in Zammad (step '{$this->other['stage']}', " .
            "HTTP status {$this->other['status']}).";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/local/slxdhelpdesk/index.php');
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['stage'])) {
            throw new \coding_exception('The \'stage\' value must be set in other.');
        }
        if (!isset($this->other['status'])) {
            throw new \coding_exception('The \'status\' value must be set in other.');
        }
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
