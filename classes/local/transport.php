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
 * Minimal HTTP transport used by the Zammad client, so that it can be replaced in tests.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface transport {
    /**
     * Sends a JSON request.
     *
     * @param string $method HTTP method (GET or POST)
     * @param string $url absolute URL
     * @param string $token Zammad API token
     * @param array|null $data body, encoded as JSON (null for none)
     * @return array{status: int, body: string} status 0 when the server could not be reached
     */
    public function request(string $method, string $url, string $token, ?array $data = null): array;
}
