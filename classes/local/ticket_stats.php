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
 * Aggregated statistics of the Zammad tickets created in a period: volume, states, priorities, response and
 * resolution times and SLA breaches. It returns counts and averages only, never the content of a ticket.
 *
 * Times are given twice: wall clock minutes (from the ticket timestamps) and the business minutes that Zammad
 * computes with the calendar of the SLA that applies to the ticket (first_response_in_min, close_in_min).
 * A breach is a first response or a resolution after the SLA deadline (Zammad stores it as a negative
 * first_response_diff_in_min or close_diff_in_min).
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ticket_stats {
    /** @var int Tickets per page requested to Zammad. */
    public const PER_PAGE = 100;

    /** @var int Maximum number of pages read (safety limit: 20 000 tickets). */
    public const MAX_PAGES = 200;

    /** @var string[] State types that are not real tickets (merged into another one or removed). */
    public const IGNORED_TYPES = ['merged', 'removed'];

    /** @var string State type of the closed tickets. */
    public const CLOSED_TYPE = 'closed';

    /**
     * Constructor.
     *
     * @param zammad_client $client client with a token that can read the tickets
     */
    public function __construct(
        /** @var zammad_client Zammad client. */
        private readonly zammad_client $client,
    ) {
    }

    /**
     * Statistics of the tickets created in the period.
     *
     * @param int $from start of the period (timestamp, 0 = no limit)
     * @param int $to end of the period (timestamp, 0 = no limit)
     * @param int|null $now current time (for the overdue open tickets; null = time())
     * @return array see {@see self::empty_stats()}
     * @throws api_exception when Zammad cannot be reached or the token cannot read tickets ('nopermission')
     */
    public function compute(int $from, int $to, ?int $now = null): array {
        $now ??= time();
        if (!self::can_read($this->client->get_me())) {
            throw new api_exception('nopermission', 403);
        }
        $types = $this->client->list_state_types();
        $stats = self::empty_stats($from, $to);
        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $tickets = $this->client->list_tickets($page, self::PER_PAGE);
            foreach ($tickets as $ticket) {
                $created = self::time($ticket['created_at'] ?? null);
                if ($created === null || ($from && $created < $from) || ($to && $created > $to)) {
                    continue;
                }
                self::add($stats, $ticket, $created, $types, $now);
            }
            if (count($tickets) < self::PER_PAGE) {
                break;
            }
            if ($page === self::MAX_PAGES) {
                $stats['truncated'] = true;
            }
        }
        return self::finish($stats);
    }

    /**
     * Whether the user of the token can read tickets of at least one group.
     *
     * @param array $me user returned by /users/me
     * @return bool
     */
    public static function can_read(array $me): bool {
        foreach ((array) ($me['group_ids'] ?? []) as $access) {
            if (array_intersect((array) $access, ['read', 'full'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Empty statistics.
     *
     * @param int $from start of the period
     * @param int $to end of the period
     * @return array
     */
    public static function empty_stats(int $from, int $to): array {
        return [
            'from' => $from,
            'to' => $to,
            'total' => 0,
            'open' => 0,
            'closed' => 0,
            'bystate' => [],
            'bypriority' => [],
            'firstresponse' => self::empty_times(),
            'resolution' => self::empty_times(),
            'overdue' => 0,
            'truncated' => false,
        ];
    }

    /**
     * Empty time accumulator.
     *
     * @return array
     */
    private static function empty_times(): array {
        // Counts: tickets measured (wall clock), measured by Zammad (business time), with an SLA, breached.
        return ['n' => 0, 'sum' => 0, 'avgminutes' => null, 'businessn' => 0, 'businesssum' => 0,
            'avgbusinessminutes' => null, 'slan' => 0, 'breached' => 0];
    }

    /**
     * Adds a ticket to the statistics.
     *
     * @param array $stats statistics (modified)
     * @param array $ticket ticket returned by Zammad (expanded)
     * @param int $created creation time
     * @param string[] $types state name => state type
     * @param int $now current time
     * @return void
     */
    private static function add(array &$stats, array $ticket, int $created, array $types, int $now): void {
        $state = (string) ($ticket['state'] ?? '');
        $type = $types[$state] ?? $state;
        if (in_array($type, self::IGNORED_TYPES, true)) {
            return;
        }
        $priority = (string) ($ticket['priority'] ?? '');
        $closed = $type === self::CLOSED_TYPE;

        $stats['total']++;
        $stats[$closed ? 'closed' : 'open']++;
        $stats['bystate'][$state] = ($stats['bystate'][$state] ?? 0) + 1;
        $stats['bypriority'][$priority] ??= ['tickets' => 0, 'firstresponse' => self::empty_times(),
            'resolution' => self::empty_times()];
        $stats['bypriority'][$priority]['tickets']++;

        $measures = [
            'firstresponse' => ['first_response_at', 'first_response_in_min', 'first_response_diff_in_min', true],
            'resolution' => ['close_at', 'close_in_min', 'close_diff_in_min', $closed],
        ];
        foreach ($measures as $key => [$atfield, $minfield, $difffield, $applies]) {
            if (!$applies) {
                continue;
            }
            $at = self::time($ticket[$atfield] ?? null);
            foreach ([&$stats[$key], &$stats['bypriority'][$priority][$key]] as &$acc) {
                if ($at !== null && $at >= $created) {
                    $acc['n']++;
                    $acc['sum'] += intdiv($at - $created, 60);
                }
                if (isset($ticket[$minfield]) && is_numeric($ticket[$minfield])) {
                    $acc['businessn']++;
                    $acc['businesssum'] += (int) $ticket[$minfield];
                }
                if (isset($ticket[$difffield]) && is_numeric($ticket[$difffield])) {
                    $acc['slan']++;
                    if ((int) $ticket[$difffield] < 0) {
                        $acc['breached']++;
                    }
                }
            }
            unset($acc);
        }

        // Open tickets whose next SLA deadline has already passed.
        $escalation = self::time($ticket['escalation_at'] ?? null);
        if (!$closed && $escalation !== null && $escalation < $now) {
            $stats['overdue']++;
        }
    }

    /**
     * Computes the averages and sorts the groups.
     *
     * @param array $stats
     * @return array
     */
    private static function finish(array $stats): array {
        $average = function (array $acc): array {
            $acc['avgminutes'] = $acc['n'] ? $acc['sum'] / $acc['n'] : null;
            $acc['avgbusinessminutes'] = $acc['businessn'] ? $acc['businesssum'] / $acc['businessn'] : null;
            return $acc;
        };
        foreach (['firstresponse', 'resolution'] as $key) {
            $stats[$key] = $average($stats[$key]);
            foreach ($stats['bypriority'] as &$group) {
                $group[$key] = $average($group[$key]);
            }
            unset($group);
        }
        // Zammad priorities start with their level ("1 ...", "2 ..."), so a natural sort keeps their order.
        uksort($stats['bypriority'], 'strnatcasecmp');
        ksort($stats['bystate'], SORT_NATURAL | SORT_FLAG_CASE);
        return $stats;
    }

    /**
     * Parses a Zammad timestamp (ISO 8601).
     *
     * @param mixed $value
     * @return int|null
     */
    private static function time($value): ?int {
        if (!is_string($value) || $value === '') {
            return null;
        }
        $time = strtotime($value);
        return $time === false ? null : $time;
    }
}
