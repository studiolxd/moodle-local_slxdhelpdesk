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
 * Client of the Zammad REST API, limited to what the support form and the ticket statistics need.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class zammad_client {
    /** @var string Base URL of the API, without the trailing slash. */
    private string $apiurl;

    /**
     * Constructor.
     *
     * @param string $baseurl URL of the Zammad server (e.g. https://support.example.com)
     * @param string $token API token
     * @param transport $transport HTTP transport
     */
    public function __construct(
        string $baseurl,
        /** @var string API token. */
        private readonly string $token,
        /** @var transport HTTP transport. */
        private readonly transport $transport,
    ) {
        $this->apiurl = rtrim($baseurl, '/') . '/api/v1';
    }

    /**
     * Builds the client from the plugin settings.
     *
     * @return self
     */
    public static function from_config(): self {
        $simulation = config::get_simulation();
        if ($simulation !== '') {
            return new self('https://zammad.invalid', 'simulated', new simulated_transport($simulation === 'error'));
        }
        return new self(
            (string) config::get('zammadurl', ''),
            (string) config::get('token', ''),
            new curl_transport((bool) config::get('verifytls', 1)),
        );
    }

    /**
     * Builds the client used for the ticket statistics, with the reports token (or the form token).
     *
     * @return self
     */
    public static function for_statistics(): self {
        $simulation = config::get_simulation();
        if ($simulation !== '') {
            return new self('https://zammad.invalid', 'simulated', new simulated_transport($simulation === 'error'));
        }
        return new self(
            (string) config::get('zammadurl', ''),
            config::get_stats_token(),
            new curl_transport((bool) config::get('verifytls', 1)),
        );
    }

    /**
     * Checks the connection and the token.
     *
     * @return string login of the user that owns the token
     * @throws api_exception
     */
    public function test_connection(): string {
        $response = $this->transport->request('GET', $this->apiurl . '/users/me', $this->token);
        $data = $this->decode($response, 'connection', [200]);
        return (string) ($data['login'] ?? '');
    }

    /**
     * Creates the customer if no user has that email yet.
     *
     * Zammad answers 422 when the email is already registered, which is fine: the ticket links the
     * existing customer with "guess:<email>".
     *
     * @param array $customer payload built by {@see payload_builder::customer()}
     * @throws api_exception
     */
    public function ensure_customer(array $customer): void {
        $response = $this->transport->request('POST', $this->apiurl . '/users', $this->token, $customer);
        if ($response['status'] === 422) {
            return;
        }
        $this->decode($response, 'customer', [200, 201]);
    }

    /**
     * Creates a ticket.
     *
     * @param array $ticket payload built by {@see payload_builder::ticket()}
     * @return string ticket number
     * @throws api_exception
     */
    public function create_ticket(array $ticket): string {
        $response = $this->transport->request('POST', $this->apiurl . '/tickets', $this->token, $ticket);
        $data = $this->decode($response, 'ticket', [200, 201]);
        $number = (string) ($data['number'] ?? '');
        if ($number === '') {
            throw new api_exception('ticket', $response['status']);
        }
        return $number;
    }

    /**
     * The Zammad user that owns the token, with its group access (used to check read access).
     *
     * @return array user record as returned by /users/me
     * @throws api_exception
     */
    public function get_me(): array {
        $response = $this->transport->request('GET', $this->apiurl . '/users/me', $this->token);
        return $this->decode($response, 'stats', [200]);
    }

    /**
     * One page of the tickets the token can read, oldest first, with the names of state, priority and group.
     *
     * It reads the database through the REST index, not the search engine, so recent tickets are included.
     *
     * @param int $page page number, from 1
     * @param int $perpage tickets per page (Zammad accepts up to 100)
     * @return array[] tickets
     * @throws api_exception
     */
    public function list_tickets(int $page, int $perpage = 100): array {
        $url = $this->apiurl . '/tickets?expand=true&page=' . $page . '&per_page=' . $perpage;
        $response = $this->transport->request('GET', $url, $this->token);
        return array_values(array_filter($this->decode($response, 'stats', [200]), 'is_array'));
    }

    /**
     * Ticket states with the name of their type (new, open, pending reminder, pending action, closed, merged...).
     *
     * @return string[] state name => state type name
     * @throws api_exception
     */
    public function list_state_types(): array {
        $response = $this->transport->request('GET', $this->apiurl . '/ticket_states?expand=true', $this->token);
        $types = [];
        foreach ($this->decode($response, 'stats', [200]) as $state) {
            if (is_array($state) && isset($state['name'])) {
                $types[(string) $state['name']] = (string) ($state['state_type'] ?? '');
            }
        }
        return $types;
    }

    /**
     * Checks the status of a response and decodes its JSON body.
     *
     * @param array $response response of the transport
     * @param string $stage step, for the error
     * @param int[] $expected accepted HTTP statuses
     * @return array
     * @throws api_exception
     */
    private function decode(array $response, string $stage, array $expected): array {
        if (!in_array($response['status'], $expected, true)) {
            throw new api_exception($stage, $response['status']);
        }
        $data = json_decode($response['body'], true);
        if (!is_array($data)) {
            throw new api_exception($stage, $response['status']);
        }
        return $data;
    }
}
