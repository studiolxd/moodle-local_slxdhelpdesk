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
use local_slxdhelpdesk\local\zammad_client;
use local_slxdhelpdesk\tests\fake_transport;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the Zammad API client, with a fake HTTP transport.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_slxdhelpdesk\local\zammad_client
 * @covers \local_slxdhelpdesk\local\api_exception
 */
#[CoversClass(zammad_client::class)]
#[CoversClass(api_exception::class)]
final class zammad_client_test extends \advanced_testcase {
    public function test_create_ticket(): void {
        $transport = new fake_transport([201, ['id' => 7, 'number' => '31007']]);
        $client = new zammad_client('https://zammad.example.com/', 'secret', $transport);

        $this->assertSame('31007', $client->create_ticket(['title' => 'Help']));
        $this->assertSame([[
            'method' => 'POST',
            'url' => 'https://zammad.example.com/api/v1/tickets',
            'token' => 'secret',
            'data' => ['title' => 'Help'],
        ]], $transport->requests);
    }

    public function test_ensure_customer_created_or_existing(): void {
        $transport = new fake_transport([201, ['id' => 3]], [422, ['error' => 'Email address is already used']]);
        $client = new zammad_client('https://zammad.example.com', 'secret', $transport);

        $client->ensure_customer(['email' => 'ana@example.com']);
        // An existing customer is not an error: the ticket links it with "guess:<email>".
        $client->ensure_customer(['email' => 'ana@example.com']);
        $this->assertCount(2, $transport->requests);
        $this->assertSame('https://zammad.example.com/api/v1/users', $transport->requests[0]['url']);
    }

    public function test_test_connection(): void {
        $transport = new fake_transport([200, ['id' => 5, 'login' => 'integration@example.com']]);
        $client = new zammad_client('https://zammad.example.com', 'secret', $transport);

        $this->assertSame('integration@example.com', $client->test_connection());
        $this->assertSame('GET', $transport->requests[0]['method']);
        $this->assertSame('https://zammad.example.com/api/v1/users/me', $transport->requests[0]['url']);
    }

    /**
     * API errors and the step and status they report.
     *
     * @return array
     */
    public static function api_errors_provider(): array {
        return [
            'customer: invalid token' => ['customer', [401, '{"error":"Invalid token"}'], 'customer', 401],
            'customer: unreachable' => ['customer', [0, ''], 'customer', 0],
            'ticket: forbidden group' => ['ticket', [403, '{"error":"Not authorized"}'], 'ticket', 403],
            'ticket: server error' => ['ticket', [500, '<html>'], 'ticket', 500],
            'ticket: not JSON' => ['ticket', [201, '<html>'], 'ticket', 201],
            'ticket: no number' => ['ticket', [201, '{"id":9}'], 'ticket', 201],
            'connection: unreachable' => ['connection', [0, ''], 'connection', 0],
        ];
    }

    /**
     * Errors are reported with the step and the HTTP status, without the response body.
     *
     * @param string $call method to call
     * @param array $response response of the fake server
     * @param string $stage expected step
     * @param int $status expected status
     * @dataProvider api_errors_provider
     */
    #[DataProvider('api_errors_provider')]
    public function test_api_errors(string $call, array $response, string $stage, int $status): void {
        $client = new zammad_client('https://zammad.example.com', 'secret', new fake_transport($response));
        try {
            match ($call) {
                'customer' => $client->ensure_customer(['email' => 'ana@example.com']),
                'ticket' => $client->create_ticket(['title' => 'Help']),
                'connection' => $client->test_connection(),
            };
            $this->fail('An api_exception was expected');
        } catch (api_exception $e) {
            $this->assertSame($stage, $e->stage);
            $this->assertSame($status, $e->status);
            $this->assertStringNotContainsString('ana@example.com', $e->getMessage() . $e->debuginfo);
            $this->assertStringNotContainsString('secret', $e->getMessage() . $e->debuginfo);
        }
    }

    public function test_from_config(): void {
        $this->resetAfterTest();
        set_config('zammadurl', 'https://zammad.example.com', 'local_slxdhelpdesk');
        set_config('token', 'secret', 'local_slxdhelpdesk');
        // The simulation is only honoured on Behat test sites.
        set_config('simulate', 'success', 'local_slxdhelpdesk');
        $this->assertInstanceOf(zammad_client::class, zammad_client::from_config());
        $this->assertSame('', \local_slxdhelpdesk\local\config::get_simulation());
    }
}
