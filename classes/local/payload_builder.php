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
 * Builds the bodies of the Zammad API requests.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class payload_builder {
    /**
     * Body of POST /api/v1/users to create the customer.
     *
     * @param submission $submission
     * @return array
     */
    public static function customer(submission $submission): array {
        return [
            'email' => $submission->email,
            'login' => $submission->email,
            'firstname' => $submission->firstname,
            'lastname' => $submission->lastname,
            'roles' => ['Customer'],
        ];
    }

    /**
     * Body of POST /api/v1/tickets.
     *
     * The priority is not set: Zammad triggers assign it (and may move the group) from the query type.
     *
     * @param submission $submission
     * @param string $group Zammad group that receives the ticket
     * @param string $attribute name of the ticket attribute that receives the query type ('' for none)
     * @return array
     */
    public static function ticket(submission $submission, string $group, string $attribute): array {
        $article = [
            'subject' => $submission->subject,
            'body' => $submission->description,
            'content_type' => 'text/plain',
            'type' => 'web',
            'sender' => 'Customer',
            'internal' => false,
        ];
        if ($submission->attachment) {
            $article['attachments'] = [[
                'filename' => $submission->attachment['filename'],
                'data' => base64_encode($submission->attachment['content']),
                'mime-type' => $submission->attachment['mimetype'],
            ]];
        }
        $ticket = [
            'title' => $submission->subject,
            'group' => $group,
            'customer_id' => 'guess:' . $submission->email,
            'article' => $article,
        ];
        if ($attribute !== '') {
            $ticket[$attribute] = $submission->querytype;
        }
        $context = [
            'moodle_userid' => $submission->userid ? (string) $submission->userid : '',
            'moodle_username' => $submission->username,
            'moodle_profileurl' => $submission->profileurl,
            'moodle_pageurl' => $submission->pageurl,
            'moodle_course' => $submission->course,
            'user_agent' => $submission->useragent,
        ];
        return $ticket + array_filter($context, fn(string $value): bool => $value !== '');
    }
}
