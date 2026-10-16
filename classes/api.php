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
use local_slxdhelpdesk\local\config;
use local_slxdhelpdesk\local\ticket_stats;
use local_slxdhelpdesk\local\zammad_client;

/**
 * Internal API of the plugin for other plugins (for example, reports).
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api {
    /** @var int Seconds a failed request is remembered, so that a down server does not slow down every page. */
    public const ERROR_TTL = 120;

    /**
     * Whether the ticket statistics can be requested (Zammad URL and a token are configured).
     *
     * @return bool
     */
    public static function is_stats_configured(): bool {
        return config::is_stats_ready();
    }

    /**
     * Aggregated statistics of the tickets created in a period, cached for a few minutes.
     *
     * See {@see ticket_stats::compute()} for the structure. Counts are raw: the caller decides how to show them.
     *
     * @param int $from start of the period (timestamp, 0 = no limit)
     * @param int $to end of the period (timestamp, 0 = no limit)
     * @param zammad_client|null $client client to use (null = the one of the settings)
     * @return array
     * @throws api_exception when it is not configured ('connection', status 0), Zammad does not answer
     *         ('stats') or the token cannot read tickets ('nopermission')
     */
    public static function ticket_statistics(int $from, int $to, ?zammad_client $client = null): array {
        if (!$client && !self::is_stats_configured()) {
            throw new api_exception('connection', 0);
        }
        $cache = \cache::make('local_slxdhelpdesk', 'ticketstats');
        $key = $client ? null : $from . '_' . $to;
        if ($key !== null && ($cached = $cache->get($key)) !== false) {
            if (isset($cached['error'])) {
                if ($cached['time'] > time() - self::ERROR_TTL) {
                    throw new api_exception($cached['error'], $cached['status']);
                }
            } else {
                return $cached;
            }
        }
        try {
            $stats = (new ticket_stats($client ?? zammad_client::for_statistics()))->compute($from, $to);
        } catch (api_exception $e) {
            if ($key !== null) {
                $cache->set($key, ['error' => $e->stage, 'status' => $e->status, 'time' => time()]);
            }
            throw $e;
        }
        if ($key !== null) {
            $cache->set($key, $stats);
        }
        return $stats;
    }
}
