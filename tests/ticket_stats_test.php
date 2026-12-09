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

namespace local_slxdhelpdesk;

use local_slxdhelpdesk\local\api_exception;
use local_slxdhelpdesk\local\ticket_stats;
use local_slxdhelpdesk\local\zammad_client;
use local_slxdhelpdesk\tests\fake_transport;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ticket_stats::class)]
#[CoversClass(api::class)]
/**
 * Tests for the aggregated ticket statistics and the internal API.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_slxdhelpdesk\local\ticket_stats
 * @covers \local_slxdhelpdesk\api
 */
final class ticket_stats_test extends \advanced_testcase {
    /** @var array User with read access. */
    private const ME = ['id' => 9, 'login' => 'reports', 'group_ids' => ['1' => ['read', 'overview']]];

    /** @var array Ticket states. */
    private const STATES = [
        ['name' => 'new', 'state_type' => 'new'],
        ['name' => 'closed', 'state_type' => 'closed'],
        ['name' => 'merged', 'state_type' => 'merged'],
    ];

    /**
     * Builds a ticket.
     *
     * @param string $created creation time (ISO 8601)
     * @param string $state state name
     * @param string $priority priority name
     * @param array $extra other fields
     * @return array
     */
    private static function ticket(string $created, string $state, string $priority, array $extra = []): array {
        return ['created_at' => $created, 'state' => $state, 'priority' => $priority] + $extra;
    }

    public function test_compute(): void {
        $tickets = [
            // Before the period: ignored.
            self::ticket('2025-12-31T10:00:00Z', 'closed', '3 Alta'),
            // Answered in 60 min (30 business), closed in 120 min within the SLA.
            self::ticket('2026-01-10T10:00:00Z', 'closed', '3 Alta', [
                'first_response_at' => '2026-01-10T11:00:00Z', 'first_response_in_min' => 30,
                'first_response_diff_in_min' => 450, 'close_at' => '2026-01-10T12:00:00Z', 'close_in_min' => 90,
                'close_diff_in_min' => -10,
            ]),
            // Open, answered late and overdue.
            self::ticket('2026-02-01T10:00:00Z', 'new', '1 Crítica', [
                'first_response_at' => '2026-02-01T13:00:00Z', 'first_response_in_min' => 180,
                'first_response_diff_in_min' => -120, 'escalation_at' => '2026-02-01T14:00:00Z',
            ]),
            // Merged: not counted.
            self::ticket('2026-03-01T10:00:00Z', 'merged', '3 Alta'),
        ];
        $transport = new fake_transport([200, self::ME], [200, self::STATES], [200, $tickets]);
        $client = new zammad_client('https://zammad.example.com', 'secret', $transport);
        $stats = (new ticket_stats($client))->compute(
            strtotime('2026-01-01T00:00:00Z'),
            strtotime('2026-12-31T23:59:59Z'),
            strtotime('2026-06-01T00:00:00Z')
        );

        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['open']);
        $this->assertSame(1, $stats['closed']);
        $this->assertSame(['closed' => 1, 'new' => 1], $stats['bystate']);
        $this->assertSame(['1 Crítica', '3 Alta'], array_keys($stats['bypriority']));
        $this->assertSame(2, $stats['firstresponse']['n']);
        $this->assertEqualsWithDelta(120.0, $stats['firstresponse']['avgminutes'], 0.01);
        $this->assertEqualsWithDelta(105.0, $stats['firstresponse']['avgbusinessminutes'], 0.01);
        $this->assertSame(2, $stats['firstresponse']['slan']);
        $this->assertSame(1, $stats['firstresponse']['breached']);
        $this->assertSame(1, $stats['resolution']['n']);
        $this->assertEqualsWithDelta(120.0, $stats['resolution']['avgminutes'], 0.01);
        $this->assertSame(1, $stats['resolution']['breached']);
        $this->assertSame(1, $stats['overdue']);
        $this->assertSame(1, $stats['bypriority']['1 Crítica']['firstresponse']['breached']);
        $this->assertFalse($stats['truncated']);
        // A short page is the last one: only one tickets request.
        $this->assertCount(3, $transport->requests);
        $this->assertStringContainsString('/api/v1/tickets?expand=true&page=1&per_page=100', $transport->requests[2]['url']);
    }

    public function test_compute_without_read_access(): void {
        $transport = new fake_transport([200, ['id' => 5, 'group_ids' => ['1' => ['create']]]]);
        $client = new zammad_client('https://zammad.example.com', 'secret', $transport);
        try {
            (new ticket_stats($client))->compute(0, 0);
            $this->fail('Expected an exception');
        } catch (api_exception $e) {
            $this->assertSame('nopermission', $e->stage);
        }
    }

    public function test_api_not_configured(): void {
        $this->resetAfterTest();
        $this->assertFalse(api::is_stats_configured());
        $this->expectException(api_exception::class);
        api::ticket_statistics(0, 0);
    }

    public function test_api_configured_and_cached(): void {
        $this->resetAfterTest();
        set_config('zammadurl', 'https://zammad.example.com', 'local_slxdhelpdesk');
        set_config('token', 'formtoken', 'local_slxdhelpdesk');
        $this->assertTrue(api::is_stats_configured());
        $this->assertSame('formtoken', local\config::get_stats_token());
        set_config('statstoken', 'readtoken', 'local_slxdhelpdesk');
        $this->assertSame('readtoken', local\config::get_stats_token());

        // With an injected client the result is computed and not cached.
        $transport = new fake_transport([200, self::ME], [200, self::STATES], [200, []]);
        $stats = api::ticket_statistics(0, 0, new zammad_client('https://zammad.example.com', 'x', $transport));
        $this->assertSame(0, $stats['total']);
    }

    public function test_server_down(): void {
        $transport = new fake_transport([0, '']);
        $client = new zammad_client('https://zammad.example.com', 'secret', $transport);
        $this->expectException(api_exception::class);
        (new ticket_stats($client))->compute(0, 0);
    }
}
