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
 * Support page: form that creates a ticket in Zammad. It is available without logging in.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Load Moodle config. __DIR__ resolves symlinks, so the standard
// '../../config.php' breaks when this plugin dir is symlinked into
// Moodle for development. Resolve config.php via the web document root
// (the Moodle web root in both the legacy and 5.x `public/` layouts);
// fall back to the relative path for CLI / non-symlinked installs.
// Login is optional: people who cannot log in must be able to ask for help.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(
    (!empty($_SERVER['DOCUMENT_ROOT'])
        && is_file(rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php'))
        ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/config.php'
        : __DIR__ . '/../../config.php'
);

use local_slxdhelpdesk\form\support_form;
use local_slxdhelpdesk\local\antispam;
use local_slxdhelpdesk\local\api_exception;
use local_slxdhelpdesk\local\config;
use local_slxdhelpdesk\local\helpdesk;
use local_slxdhelpdesk\local\submission;

$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);
$courseid = optional_param('courseid', 0, PARAM_INT);

// Origin page: the returnurl parameter or, failing that, the referer if it belongs to this site.
if ($returnurl === '') {
    $referer = clean_param(get_local_referer(false), PARAM_LOCALURL);
    if ($referer !== '' && !str_contains($referer, '/local/slxdhelpdesk/')) {
        $returnurl = $referer;
    }
}
$originurl = $returnurl !== '' ? new moodle_url($returnurl) : null;
if (!$courseid && $originurl && str_ends_with($originurl->get_path(), '/course/view.php')) {
    $courseid = (int) $originurl->param('id');
}
$course = null;
if ($courseid && $courseid != SITEID) {
    $course = $DB->get_record('course', ['id' => $courseid], 'id, fullname') ?: null;
}

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/slxdhelpdesk/index.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pagetitle', 'local_slxdhelpdesk'));
$PAGE->set_heading(get_string('pagetitle', 'local_slxdhelpdesk'));
// The page is not in the navigation: add it to the breadcrumb ("Home » Support").
$PAGE->navbar->add(get_string('pagetitle', 'local_slxdhelpdesk'), $PAGE->url);

$supportemail = config::get_support_email();
$alternative = ['supportemail' => $supportemail, 'hassupportemail' => $supportemail !== ''];

if (!config::is_ready()) {
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('local_slxdhelpdesk/disabled', $alternative);
    echo $OUTPUT->footer();
    exit;
}

$user = (isloggedin() && !isguestuser()) ? $USER : null;
$form = new support_form(null, [
    'user' => $user,
    'querytypes' => config::get_query_types(),
    'maxbytes' => config::get_max_bytes(),
]);
$form->set_data(['returnurl' => $returnurl, 'courseid' => $course->id ?? 0]);

$antispam = antispam::from_config();
$now = time();
if (!$form->is_submitted() || empty($SESSION->local_slxdhelpdesk_started)) {
    $SESSION->local_slxdhelpdesk_started = $now;
}

$error = null;
if ($data = $form->get_data()) {
    $keys = antispam::keys((int) ($user->id ?? 0), getremoteaddr(''), session_id());
    if (antispam::is_honeypot_filled(optional_param(antispam::HONEYPOT, '', PARAM_RAW))) {
        $error = 'error_spam';
    } else if (!$user && $antispam->is_too_fast((int) $SESSION->local_slxdhelpdesk_started, $now)) {
        $error = 'error_toofast';
    } else if ($antispam->is_rate_limited($keys, $now)) {
        $error = 'error_ratelimit';
    } else {
        $submission = submission::create(
            $data,
            $user,
            $originurl ? $originurl->out(false) : '',
            $course,
            core_useragent::get_user_agent_string() ?: ''
        );
        $submission->attachment = $form->get_attachment();
        try {
            $number = helpdesk::from_config()->submit($submission);
            $antispam->record($keys, $now);
            unset($SESSION->local_slxdhelpdesk_started);
            echo $OUTPUT->header();
            echo $OUTPUT->render_from_template('local_slxdhelpdesk/confirmation', [
                'ticketnumber' => $number,
                'email' => $submission->email,
                'continueurl' => $originurl ? $originurl->out(false) : (new moodle_url('/'))->out(false),
            ]);
            echo $OUTPUT->footer();
            exit;
        } catch (api_exception $e) {
            $antispam->record($keys, $now);
            $error = 'error_api';
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_slxdhelpdesk/page', $alternative + [
    'loggedin' => (bool) $user,
    'error' => $error ? get_string($error, 'local_slxdhelpdesk') : '',
    'showalternative' => in_array($error, ['error_api', 'error_ratelimit', 'error_spam'], true),
    'form' => $form->render(),
]);
echo $OUTPUT->footer();
