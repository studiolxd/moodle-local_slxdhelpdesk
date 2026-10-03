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
 * Anti-spam checks of the support form: honeypot field, minimum filling time and rate limit.
 *
 * The rate limit keeps, for one hour, the times of the recent submissions per IP address, session and
 * user. Keys are hashed, so the cache holds no IP addresses or session ids.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class antispam {
    /** @var int Window of the rate limit, in seconds. */
    public const WINDOW = 3600;

    /** @var string Name of the honeypot field. */
    public const HONEYPOT = 'website';

    /** @var \cache Cache of recent submissions. */
    private \cache $cache;

    /**
     * Constructor.
     *
     * @param int $limit submissions allowed per key in the window (0 for no limit)
     * @param int $mintime minimum seconds between showing the form and sending it (0 for no check)
     */
    public function __construct(
        /** @var int Submissions allowed per key in the window (0 for no limit). */
        private readonly int $limit,
        /** @var int Minimum seconds between showing the form and sending it (0 for no check). */
        private readonly int $mintime,
    ) {
        $this->cache = \cache::make('local_slxdhelpdesk', 'submissions');
    }

    /**
     * Builds the checker from the plugin settings.
     *
     * @return self
     */
    public static function from_config(): self {
        return new self(
            (int) config::get('ratelimit', config::DEFAULT_RATELIMIT),
            (int) config::get('mintime', config::DEFAULT_MINTIME),
        );
    }

    /**
     * Whether the hidden honeypot field was filled in (only bots do).
     *
     * @param string $value submitted value of the honeypot field
     * @return bool
     */
    public static function is_honeypot_filled(string $value): bool {
        return trim($value) !== '';
    }

    /**
     * Whether the form was sent too quickly after it was shown.
     *
     * @param int $started time the form was shown (0 if unknown)
     * @param int $now current time
     * @return bool
     */
    public function is_too_fast(int $started, int $now): bool {
        if ($this->mintime <= 0) {
            return false;
        }
        return $started <= 0 || ($now - $started) < $this->mintime;
    }

    /**
     * Cache keys that identify the sender.
     *
     * @param int $userid logged-in user id (0 when not logged in)
     * @param string $ip IP address
     * @param string $sessionid session id
     * @return string[]
     */
    public static function keys(int $userid, string $ip, string $sessionid): array {
        $keys = [];
        if ($userid > 0) {
            $keys[] = 'u' . $userid;
        }
        if ($ip !== '') {
            $keys[] = 'i' . sha1('ip:' . $ip);
        }
        if ($sessionid !== '') {
            $keys[] = 's' . sha1('session:' . $sessionid);
        }
        return $keys;
    }

    /**
     * Whether any of the keys has reached the limit of submissions.
     *
     * @param string[] $keys keys of the sender
     * @param int $now current time
     * @return bool
     */
    public function is_rate_limited(array $keys, int $now): bool {
        if ($this->limit <= 0) {
            return false;
        }
        foreach ($keys as $key) {
            if (count($this->recent($key, $now)) >= $this->limit) {
                return true;
            }
        }
        return false;
    }

    /**
     * Records a submission for all the keys of the sender.
     *
     * @param string[] $keys keys of the sender
     * @param int $now current time
     */
    public function record(array $keys, int $now): void {
        foreach ($keys as $key) {
            $times = $this->recent($key, $now);
            $times[] = $now;
            $this->cache->set($key, $times);
        }
    }

    /**
     * Times of the submissions of a key within the window.
     *
     * @param string $key
     * @param int $now
     * @return int[]
     */
    private function recent(string $key, int $now): array {
        $times = $this->cache->get($key);
        if (!is_array($times)) {
            return [];
        }
        return array_values(array_filter($times, fn($time): bool => (int) $time > $now - self::WINDOW));
    }
}
