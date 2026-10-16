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
 * Access to the plugin settings, with the defaults applied.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class config {
    /** @var string Default query types: one Zammad option value per line, optionally followed by "|label". */
    public const DEFAULT_QUERYTYPES = "no_puedo_acceder\nmatricula\ncursos_contenidos\ndiploma\notra";

    /** @var string Default name of the Zammad ticket attribute that receives the query type. */
    public const DEFAULT_ATTRIBUTE = 'tipo_consulta';

    /** @var string Default Zammad group (it exists in every Zammad installation). */
    public const DEFAULT_GROUP = 'Users';

    /** @var int Default maximum attachment size in bytes. */
    public const DEFAULT_MAXBYTES = 2097152;

    /** @var int Default number of submissions allowed per hour and IP address, session or user. */
    public const DEFAULT_RATELIMIT = 5;

    /** @var int Default minimum number of seconds to fill in the form when not logged in. */
    public const DEFAULT_MINTIME = 5;

    /**
     * Returns a plugin setting.
     *
     * @param string $name
     * @param mixed $default value used when the setting is not set
     * @return mixed
     */
    public static function get(string $name, $default = null) {
        $value = get_config('local_slxdhelpdesk', $name);
        return ($value === false || $value === null) ? $default : $value;
    }

    /**
     * Whether the form is enabled and the connection to Zammad is configured.
     *
     * @return bool
     */
    public static function is_ready(): bool {
        if (!self::get('enabled', 0)) {
            return false;
        }
        if (self::get_simulation() !== '') {
            return true;
        }
        return trim((string) self::get('zammadurl', '')) !== '' && trim((string) self::get('token', '')) !== '';
    }

    /**
     * Token used to read the tickets for the statistics: the reports token, or the form token if it is empty.
     *
     * @return string empty when there is no token at all
     */
    public static function get_stats_token(): string {
        $token = trim((string) self::get('statstoken', ''));
        return $token !== '' ? $token : trim((string) self::get('token', ''));
    }

    /**
     * Whether the ticket statistics can be requested (URL and a token; the form does not have to be enabled).
     *
     * @return bool
     */
    public static function is_stats_ready(): bool {
        if (self::get_simulation() !== '') {
            return true;
        }
        return trim((string) self::get('zammadurl', '')) !== '' && self::get_stats_token() !== '';
    }

    /**
     * Simulated Zammad response ('success' or 'error'), honoured only on Behat test sites.
     *
     * @return string empty when Zammad must be called for real
     */
    public static function get_simulation(): string {
        if (!defined('BEHAT_SITE_RUNNING')) {
            return '';
        }
        $mode = (string) self::get('simulate', '');
        return in_array($mode, ['success', 'error'], true) ? $mode : '';
    }

    /**
     * Query types offered in the form, as Zammad option value => label.
     *
     * Each line of the setting is "value" or "value|label". Without a label, the language string
     * "querytype_<value>" is used if it exists, and the value itself otherwise.
     *
     * @param string|null $raw setting value (null to read it from the configuration)
     * @return array<string, string>
     */
    public static function get_query_types(?string $raw = null): array {
        $raw ??= (string) self::get('querytypes', self::DEFAULT_QUERYTYPES);
        $sm = get_string_manager();
        $types = [];
        foreach (preg_split('/\R/', $raw) as $line) {
            $parts = explode('|', $line, 2);
            $value = clean_param(trim($parts[0]), PARAM_ALPHANUMEXT);
            if ($value === '') {
                continue;
            }
            $label = trim($parts[1] ?? '');
            if ($label === '') {
                $label = $sm->string_exists('querytype_' . $value, 'local_slxdhelpdesk')
                    ? get_string('querytype_' . $value, 'local_slxdhelpdesk') : $value;
            }
            $types[$value] = format_string($label, true, ['context' => \context_system::instance()]);
        }
        return $types;
    }

    /**
     * Maximum attachment size in bytes, never above the site limit.
     *
     * @return int
     */
    public static function get_max_bytes(): int {
        global $CFG;
        $bytes = (int) self::get('maxbytes', self::DEFAULT_MAXBYTES);
        return (int) get_max_upload_file_size($CFG->maxbytes, $bytes ?: self::DEFAULT_MAXBYTES);
    }

    /**
     * Site support email, offered as an alternative when a ticket cannot be created.
     *
     * @return string empty if the site has none
     */
    public static function get_support_email(): string {
        global $CFG;
        return validate_email($CFG->supportemail ?? '') ? $CFG->supportemail : '';
    }
}
