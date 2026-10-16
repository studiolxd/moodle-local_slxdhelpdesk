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

namespace local_slxdhelpdesk\local;

/**
 * Error talking to Zammad. It carries no personal data, so it can be logged as is.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api_exception extends \moodle_exception {
    /**
     * Constructor.
     *
     * @param string $stage step that failed: 'connection', 'customer', 'ticket', 'stats' or 'nopermission'
     * @param int $status HTTP status (0 if the server could not be reached)
     */
    public function __construct(
        /** @var string Step that failed: 'connection', 'customer', 'ticket', 'stats' or 'nopermission'. */
        public readonly string $stage,
        /** @var int HTTP status (0 if the server could not be reached). */
        public readonly int $status,
    ) {
        parent::__construct('error_api', 'local_slxdhelpdesk', '', null, "stage={$stage} status={$status}");
    }
}
