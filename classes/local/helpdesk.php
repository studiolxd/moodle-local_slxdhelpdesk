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

use local_slxdhelpdesk\event\ticket_created;
use local_slxdhelpdesk\event\ticket_failed;

/**
 * Sends support requests to Zammad and records the outcome in the Moodle log.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class helpdesk {
    /**
     * Constructor.
     *
     * @param zammad_client $client Zammad client
     * @param string $group Zammad group that receives the tickets
     * @param string $attribute ticket attribute that receives the query type ('' for none)
     */
    public function __construct(
        /** @var zammad_client Zammad client. */
        private readonly zammad_client $client,
        /** @var string Zammad group that receives the tickets. */
        private readonly string $group,
        /** @var string Ticket attribute that receives the query type. */
        private readonly string $attribute,
    ) {
    }

    /**
     * Builds the service from the plugin settings.
     *
     * @return self
     */
    public static function from_config(): self {
        return new self(
            zammad_client::from_config(),
            trim((string) config::get('group', config::DEFAULT_GROUP)),
            trim((string) config::get('attribute', config::DEFAULT_ATTRIBUTE)),
        );
    }

    /**
     * Creates the customer (if needed) and the ticket.
     *
     * Failures are logged with the step and the HTTP status only, never with the request data.
     *
     * @param submission $submission
     * @return string ticket number
     * @throws api_exception
     */
    public function submit(submission $submission): string {
        try {
            $this->client->ensure_customer(payload_builder::customer($submission));
            $number = $this->client->create_ticket(payload_builder::ticket($submission, $this->group, $this->attribute));
        } catch (api_exception $e) {
            ticket_failed::create([
                'context' => \context_system::instance(),
                'other' => ['stage' => $e->stage, 'status' => $e->status],
            ])->trigger();
            throw $e;
        }
        ticket_created::create([
            'context' => \context_system::instance(),
            'other' => ['ticketnumber' => $number, 'querytype' => $submission->querytype],
        ])->trigger();
        return $number;
    }
}
