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
 * A support request sent from the form, with the Moodle context that goes with it.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submission {
    /** @var int Maximum length of the user agent stored in the ticket. */
    private const USERAGENT_MAXLENGTH = 1000;

    /** @var int Maximum length of the URLs stored in the ticket. */
    private const URL_MAXLENGTH = 1000;

    /** @var string First name of the person (the whole name when not logged in). */
    public string $firstname = '';

    /** @var string Last name of the person (empty when not logged in). */
    public string $lastname = '';

    /** @var string Email address. */
    public string $email = '';

    /** @var string Query type (Zammad option value). */
    public string $querytype = '';

    /** @var string Subject. */
    public string $subject = '';

    /** @var string Description (plain text). */
    public string $description = '';

    /** @var array{filename: string, mimetype: string, content: string}|null Optional attachment. */
    public ?array $attachment = null;

    /** @var int Moodle user id (0 when not logged in). */
    public int $userid = 0;

    /** @var string Moodle username (empty when not logged in). */
    public string $username = '';

    /** @var string Profile URL (empty when not logged in). */
    public string $profileurl = '';

    /** @var string URL of the page the person came from (empty if unknown). */
    public string $pageurl = '';

    /** @var string Course the person came from, as "Full name (id N)" (empty if none). */
    public string $course = '';

    /** @var string Browser user agent. */
    public string $useragent = '';

    /**
     * Builds a submission from the validated form data.
     *
     * @param \stdClass $data form data (name and email are ignored when $user is given)
     * @param \stdClass|null $user logged-in user, or null when not logged in
     * @param string $pageurl URL of the origin page (already sanitised)
     * @param \stdClass|null $course course of the origin page, if any
     * @param string $useragent browser user agent
     * @return self
     */
    public static function create(
        \stdClass $data,
        ?\stdClass $user,
        string $pageurl = '',
        ?\stdClass $course = null,
        string $useragent = '',
    ): self {
        $submission = new self();
        if ($user) {
            $submission->firstname = $user->firstname;
            $submission->lastname = $user->lastname;
            $submission->email = $user->email;
            $submission->userid = (int) $user->id;
            $submission->username = $user->username;
            $submission->profileurl = (new \moodle_url('/user/profile.php', ['id' => $user->id]))->out(false);
        } else {
            $submission->firstname = trim($data->name ?? '');
            $submission->email = trim($data->email ?? '');
        }
        $submission->querytype = (string) $data->querytype;
        $submission->subject = trim($data->subject);
        $submission->description = trim($data->description);
        $submission->pageurl = \core_text::substr($pageurl, 0, self::URL_MAXLENGTH);
        if ($course) {
            $name = format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]);
            $submission->course = $name . ' (id ' . $course->id . ')';
        }
        $submission->useragent = \core_text::substr($useragent, 0, self::USERAGENT_MAXLENGTH);
        return $submission;
    }
}
