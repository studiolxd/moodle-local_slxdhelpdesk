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
 * Simulated Zammad server for acceptance tests: it answers without any network access.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class simulated_transport implements transport {
    /** @var string Ticket number returned by the simulated server. */
    public const TICKET_NUMBER = '31001';

    /**
     * Constructor.
     *
     * @param bool $fail answer every request with a server error
     */
    public function __construct(
        /** @var bool Answer every request with a server error. */
        private readonly bool $fail = false,
    ) {
    }

    #[\Override]
    public function request(string $method, string $url, string $token, ?array $data = null): array {
        if ($this->fail) {
            return ['status' => 503, 'body' => '{"error":"Service unavailable"}'];
        }
        if (str_ends_with($url, '/users/me')) {
            return ['status' => 200, 'body' => '{"id":1,"login":"simulated","group_ids":{"1":["read"]}}'];
        }
        if (str_contains($url, '/tickets?') || str_contains($url, '/ticket_states?')) {
            // No tickets: the statistics of a simulated server are empty.
            return ['status' => 200, 'body' => '[]'];
        }
        if (str_ends_with($url, '/tickets')) {
            return ['status' => 201, 'body' => json_encode(['id' => 1, 'number' => self::TICKET_NUMBER])];
        }
        return ['status' => 201, 'body' => '{"id":1}'];
    }
}
