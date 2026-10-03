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

namespace local_slxdhelpdesk\tests;

use local_slxdhelpdesk\local\transport;

/**
 * Fake HTTP transport for the tests: it records the requests and returns queued responses.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fake_transport implements transport {
    /** @var array[] Requests received, as ['method', 'url', 'token', 'data']. */
    public array $requests = [];

    /** @var array[] Responses to return, in order. */
    private array $responses;

    /**
     * Constructor.
     *
     * @param array ...$responses responses to return, as [status, body]
     */
    public function __construct(array ...$responses) {
        $this->responses = $responses;
    }

    #[\Override]
    public function request(string $method, string $url, string $token, ?array $data = null): array {
        $this->requests[] = ['method' => $method, 'url' => $url, 'token' => $token, 'data' => $data];
        [$status, $body] = array_shift($this->responses) ?? [0, ''];
        return ['status' => $status, 'body' => is_array($body) ? json_encode($body) : $body];
    }
}
