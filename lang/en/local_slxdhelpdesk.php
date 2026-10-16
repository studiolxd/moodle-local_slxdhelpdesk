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

/**
 * English strings of local_slxdhelpdesk.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['antispam'] = 'Anti-spam';
$string['antispam_desc'] = 'People who are not logged in also go through a hidden trap field. No external CAPTCHA service is used.';
$string['attachment'] = 'Screenshot or document (optional)';
$string['attachment_help'] = 'You can attach one image (PNG, JPEG, GIF or WebP) or one PDF file, for example a screenshot of the problem.';
$string['attachment_info'] = 'Image or PDF, up to {$a}.';
$string['attribute'] = 'Query type attribute';
$string['attribute_desc'] = 'Name of the Zammad ticket attribute that receives the query type. Leave empty not to send it.';
$string['backtosite'] = 'Continue';
$string['cachedef_ticketstats'] = 'Aggregated ticket statistics of a period';
$string['confirmation_email'] = 'We will answer by email at <strong>{$a}</strong>. To add information, reply to the email you will receive.';
$string['confirmation_heading'] = 'Your request has been sent';
$string['confirmation_number'] = 'Ticket number: <strong>{$a}</strong>';
$string['connection'] = 'Connection to Zammad';
$string['description'] = 'Description';
$string['disabled'] = 'The support form is not available at the moment.';
$string['email'] = 'Email address';
$string['email_help'] = 'We will send the answers to this address.';
$string['enabled'] = 'Enable the support form';
$string['enabled_desc'] = 'Shows the support form and sends the requests to Zammad.';
$string['error_api'] = 'Your request could not be sent. Please try again in a few minutes.';
$string['error_attachmentsize'] = 'The file is too large. The maximum size is {$a}.';
$string['error_attachmenttype'] = 'Only images (PNG, JPEG, GIF or WebP) and PDF files can be attached.';
$string['error_ratelimit'] = 'You have sent several requests in a short time. Please wait a while before sending another one.';
$string['error_spam'] = 'Your request could not be sent.';
$string['error_toofast'] = 'The form was sent too quickly. Please check your request and send it again.';
$string['event_ticket_created'] = 'Support ticket created';
$string['event_ticket_failed'] = 'Support ticket not created';
$string['group'] = 'Group';
$string['group_desc'] = 'Zammad group that receives the tickets. Zammad triggers may move them to another group.';
$string['honeypot'] = 'Leave this field empty';
$string['intro'] = 'Tell us what is happening and we will answer by email. Fields marked as required must be filled in.';
$string['intro_loggedin'] = 'Your request will include your user account and the page you came from, so that we can help you sooner.';
$string['maxbytes'] = 'Maximum attachment size';
$string['maxbytes_desc'] = 'Maximum size of the optional attachment (an image or a PDF file).';
$string['mintime'] = 'Minimum filling time (seconds)';
$string['mintime_desc'] = 'Requests from people who are not logged in that are sent faster than this are rejected as automatic. 0 disables the check.';
$string['name'] = 'Full name';
$string['other_contact'] = 'You can also write to <a href="mailto:{$a}">{$a}</a>.';
$string['pagetitle'] = 'Contact';
$string['pluginname'] = 'Support form (Zammad)';
$string['privacy:metadata:zammad'] = 'The support form sends the request to the Zammad help desk configured by the site administrator, which stores it as a ticket. Moodle does not keep a copy.';
$string['privacy:metadata:zammad:attachment'] = 'The optional attachment (an image or a PDF file).';
$string['privacy:metadata:zammad:course'] = 'The course of the page the person came from.';
$string['privacy:metadata:zammad:description'] = 'The subject, the description and the query type of the request.';
$string['privacy:metadata:zammad:email'] = 'The email address of the person, used to answer and to link the ticket to the person.';
$string['privacy:metadata:zammad:name'] = 'The first and last name of the person.';
$string['privacy:metadata:zammad:pageurl'] = 'The URL of the page the person came from.';
$string['privacy:metadata:zammad:profileurl'] = 'The URL of the Moodle profile of the person, if logged in.';
$string['privacy:metadata:zammad:useragent'] = 'The browser and operating system of the person.';
$string['privacy:metadata:zammad:userid'] = 'The Moodle user id of the person, if logged in.';
$string['privacy:metadata:zammad:username'] = 'The Moodle username of the person, if logged in.';
$string['querytype'] = 'Query type';
$string['querytype_cursos_contenidos'] = 'Courses and content';
$string['querytype_diploma'] = 'Certificate';
$string['querytype_matricula'] = 'Enrolment';
$string['querytype_no_puedo_acceder'] = 'I cannot log in';
$string['querytype_otra'] = 'Other';
$string['querytypes'] = 'Query types';
$string['querytypes_desc'] = 'One per line, as <code>value</code> or <code>value|label</code>. The value must match an option of the Zammad attribute. Without a label, the translated label of the plugin is used if there is one.';
$string['ratelimit'] = 'Requests per hour';
$string['ratelimit_desc'] = 'Maximum number of requests per hour from the same IP address, session or user. 0 disables the limit.';
$string['send'] = 'Send';
$string['settings'] = 'Settings';
$string['settings_intro'] = 'The support form is at <a href="{$a->formurl}">{$a->formurl}</a>. After saving the settings, <a href="{$a->testurl}">test the connection</a>.';
$string['statstoken'] = 'Reports token';
$string['statstoken_desc'] = 'Optional. Token of a Zammad user that can <strong>read</strong> the tickets (<code>ticket.agent</code> permission with <code>read</code> access to the groups), so that other plugins (for example, reports) get aggregated statistics: number of tickets, priorities, states, response and resolution times and SLA breaches. If empty, the API token is used, which usually can only create tickets.';
$string['subject'] = 'Subject';
$string['testconnection'] = 'Test the connection';
$string['testconnection_failed'] = 'The connection failed (step: {$a->stage}, HTTP status: {$a->status}). Check the URL, the token and the network access from Moodle to Zammad.';
$string['testconnection_ok'] = 'The connection works. The token belongs to the Zammad user <strong>{$a}</strong>.';
$string['tickets'] = 'Tickets';
$string['token'] = 'API token';
$string['token_desc'] = 'Token of a Zammad user that can create customers and tickets (permission <code>ticket.agent</code> with create-only access to the groups).';
$string['verifytls'] = 'Verify the TLS certificate';
$string['verifytls_desc'] = 'Disable only for local tests with self-signed certificates.';
$string['zammadurl'] = 'Zammad URL';
$string['zammadurl_desc'] = 'Base URL of the Zammad server, for example https://support.example.com.';
