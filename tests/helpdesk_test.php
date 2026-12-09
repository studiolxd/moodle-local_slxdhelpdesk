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

use local_slxdhelpdesk\event\ticket_created;
use local_slxdhelpdesk\event\ticket_failed;
use local_slxdhelpdesk\local\api_exception;
use local_slxdhelpdesk\local\helpdesk;
use local_slxdhelpdesk\local\submission;
use local_slxdhelpdesk\local\zammad_client;
use local_slxdhelpdesk\tests\fake_transport;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(helpdesk::class)]
#[CoversClass(ticket_created::class)]
#[CoversClass(ticket_failed::class)]
/**
 * Tests for the service that sends the requests to Zammad and its events.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_slxdhelpdesk\local\helpdesk
 * @covers \local_slxdhelpdesk\event\ticket_created
 * @covers \local_slxdhelpdesk\event\ticket_failed
 */
final class helpdesk_test extends \advanced_testcase {
    /**
     * A request from someone who is not logged in.
     *
     * @return submission
     */
    private function submission(): submission {
        return submission::create((object) [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'querytype' => 'matricula',
            'subject' => 'Enrolment',
            'description' => 'My enrolment request has no answer.',
        ], null);
    }

    public function test_submit_creates_customer_and_ticket(): void {
        $this->resetAfterTest();
        $transport = new fake_transport([422, '{}'], [201, ['id' => 1, 'number' => '31001']]);
        $helpdesk = new helpdesk(new zammad_client('https://zammad.example.com', 'secret', $transport), 'Support', 'tipo_consulta');

        $sink = $this->redirectEvents();
        $this->assertSame('31001', $helpdesk->submit($this->submission()));
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(2, $transport->requests);
        $this->assertSame('ana@example.com', $transport->requests[0]['data']['email']);
        $this->assertSame('Support', $transport->requests[1]['data']['group']);
        $this->assertSame('matricula', $transport->requests[1]['data']['tipo_consulta']);

        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(ticket_created::class, $event);
        $this->assertSame(['ticketnumber' => '31001', 'querytype' => 'matricula'], $event->other);
        // The event holds no personal data of the request.
        $logged = json_encode($event->get_data()) . $event->get_description();
        $this->assertStringNotContainsString('ana@example.com', $logged);
        $this->assertStringNotContainsString('Ana', $logged);
        $this->assertStringContainsString('31001', $event->get_description());
    }

    public function test_submit_failure_is_logged_and_rethrown(): void {
        $this->resetAfterTest();
        $transport = new fake_transport([201, ['id' => 3]], [500, 'Internal error']);
        $helpdesk = new helpdesk(new zammad_client('https://zammad.example.com', 'secret', $transport), 'Support', '');

        $sink = $this->redirectEvents();
        try {
            $helpdesk->submit($this->submission());
            $this->fail('An api_exception was expected');
        } catch (api_exception $e) {
            $this->assertSame('ticket', $e->stage);
        }
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(ticket_failed::class, $event);
        $this->assertSame(['stage' => 'ticket', 'status' => 500], $event->other);
        $this->assertStringNotContainsString('ana@example.com', json_encode($event->get_data()));
    }

    public function test_submit_with_simulation_off_outside_behat(): void {
        $this->resetAfterTest();
        set_config('enabled', 1, 'local_slxdhelpdesk');
        set_config('simulate', 'success', 'local_slxdhelpdesk');
        // Without URL and token, and outside Behat, the form is not ready.
        $this->assertFalse(\local_slxdhelpdesk\local\config::is_ready());
        set_config('zammadurl', 'https://zammad.example.com', 'local_slxdhelpdesk');
        set_config('token', 'secret', 'local_slxdhelpdesk');
        $this->assertTrue(\local_slxdhelpdesk\local\config::is_ready());
        set_config('enabled', 0, 'local_slxdhelpdesk');
        $this->assertFalse(\local_slxdhelpdesk\local\config::is_ready());
    }
}
