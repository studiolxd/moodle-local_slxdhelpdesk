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
 * HTTP transport based on the Moodle curl class.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class curl_transport implements transport {
    /** @var int Seconds to wait for the connection. */
    private const CONNECT_TIMEOUT = 5;

    /** @var int Seconds to wait for the whole request (attachments included). */
    private const TIMEOUT = 30;

    /**
     * Constructor.
     *
     * @param bool $verifytls verify the TLS certificate of HTTPS URLs
     */
    public function __construct(
        /** @var bool Verify the TLS certificate of HTTPS URLs. */
        private readonly bool $verifytls = true,
    ) {
    }

    #[\Override]
    public function request(string $method, string $url, string $token, ?array $data = null): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        // The URL comes from the administration settings, not from users: the Zammad server may be
        // on the same host or in a private network, which the curl security helper blocks by default.
        $curl = new \curl(['ignoresecurity' => true]);
        $curl->setHeader([
            'Authorization: Token token=' . $token,
            'Content-Type: application/json',
            'Accept: application/json',
        ]);
        $options = [
            'CURLOPT_CONNECTTIMEOUT' => self::CONNECT_TIMEOUT,
            'CURLOPT_TIMEOUT' => self::TIMEOUT,
            'CURLOPT_SSL_VERIFYPEER' => $this->verifytls,
            'CURLOPT_SSL_VERIFYHOST' => $this->verifytls ? 2 : 0,
            'CURLOPT_FOLLOWLOCATION' => false,
        ];
        if ($method === 'POST') {
            $body = $curl->post($url, json_encode($data ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $options);
        } else {
            $body = $curl->get($url, [], $options);
        }
        $status = $curl->get_errno() ? 0 : (int) ($curl->get_info()['http_code'] ?? 0);
        return ['status' => $status, 'body' => (string) $body];
    }
}
