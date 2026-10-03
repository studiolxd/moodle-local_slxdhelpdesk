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

namespace local_slxdhelpdesk\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_slxdhelpdesk\local\antispam;

/**
 * Support request form.
 *
 * Custom data:
 * - user (\stdClass|null): logged-in user, whose name and email are shown but cannot be changed.
 * - querytypes (array): query types, as value => label.
 * - maxbytes (int): maximum attachment size.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class support_form extends \moodleform {
    /** @var string[] MIME types accepted for the attachment. */
    public const ALLOWED_MIMETYPES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf'];

    #[\Override]
    protected function definition() {
        global $OUTPUT;
        $mform = $this->_form;
        $user = $this->_customdata['user'] ?? null;

        $mform->addElement('hidden', 'returnurl');
        $mform->setType('returnurl', PARAM_LOCALURL);
        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        if ($user) {
            $mform->addElement('static', 'namestatic', get_string('name', 'local_slxdhelpdesk'), s(fullname($user)));
            $mform->addElement('static', 'emailstatic', get_string('email', 'local_slxdhelpdesk'), s($user->email));
        } else {
            $mform->addElement(
                'text',
                'name',
                get_string('name', 'local_slxdhelpdesk'),
                ['maxlength' => 100, 'size' => 40, 'autocomplete' => 'name']
            );
            $mform->setType('name', PARAM_TEXT);
            $mform->addRule('name', null, 'required', null, 'client');
            $mform->addRule('name', get_string('maximumchars', '', 100), 'maxlength', 100, 'client');

            $mform->addElement(
                'text',
                'email',
                get_string('email', 'local_slxdhelpdesk'),
                ['maxlength' => 100, 'size' => 40, 'autocomplete' => 'email', 'inputmode' => 'email']
            );
            $mform->setType('email', PARAM_RAW_TRIMMED);
            $mform->addRule('email', null, 'required', null, 'client');
            $mform->addHelpButton('email', 'email', 'local_slxdhelpdesk');
        }

        $types = ['' => get_string('choosedots')] + $this->_customdata['querytypes'];
        $mform->addElement('select', 'querytype', get_string('querytype', 'local_slxdhelpdesk'), $types);
        $mform->addRule('querytype', null, 'required', null, 'client');

        $mform->addElement('text', 'subject', get_string('subject', 'local_slxdhelpdesk'), ['maxlength' => 255, 'size' => 60]);
        $mform->setType('subject', PARAM_TEXT);
        $mform->addRule('subject', null, 'required', null, 'client');
        $mform->addRule('subject', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement(
            'textarea',
            'description',
            get_string('description', 'local_slxdhelpdesk'),
            ['rows' => 8, 'cols' => 60]
        );
        $mform->setType('description', PARAM_TEXT);
        $mform->addRule('description', null, 'required', null, 'client');

        fileinput_element::register();
        $mform->updateAttributes(['enctype' => 'multipart/form-data']);
        $mform->addElement(fileinput_element::TYPE, 'attachment', get_string('attachment', 'local_slxdhelpdesk'), [
            'accept' => implode(',', self::ALLOWED_MIMETYPES),
            'info' => get_string('attachment_info', 'local_slxdhelpdesk', display_size($this->_customdata['maxbytes'])),
        ]);
        $mform->addHelpButton('attachment', 'attachment', 'local_slxdhelpdesk');

        // Honeypot: hidden from people (visually and from assistive technologies); only bots fill it in.
        $mform->addElement('html', $OUTPUT->render_from_template('local_slxdhelpdesk/honeypot', [
            'name' => antispam::HONEYPOT,
            'id' => 'id_' . antispam::HONEYPOT,
        ]));

        $this->add_action_buttons(false, get_string('send', 'local_slxdhelpdesk'));
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($this->_customdata['user'])) {
            if (trim($data['name'] ?? '') === '') {
                $errors['name'] = get_string('required');
            }
            if (!validate_email($data['email'] ?? '')) {
                $errors['email'] = get_string('invalidemail');
            }
        }
        if (!array_key_exists($data['querytype'] ?? '', $this->_customdata['querytypes'])) {
            $errors['querytype'] = get_string('required');
        }
        foreach (['subject', 'description'] as $field) {
            if (trim($data[$field] ?? '') === '') {
                $errors[$field] = get_string('required');
            }
        }
        if (!empty($files['attachment'])) {
            $error = self::validate_attachment($files['attachment'], (int) $this->_customdata['maxbytes']);
            if ($error !== null) {
                $errors['attachment'] = $error;
            }
        }
        return $errors;
    }

    /**
     * Checks the size and the real type (by content) of an uploaded file.
     *
     * @param string $path path of the uploaded file
     * @param int $maxbytes maximum size
     * @return string|null error message, or null if the file is valid
     */
    public static function validate_attachment(string $path, int $maxbytes): ?string {
        if (filesize($path) > $maxbytes) {
            return get_string('error_attachmentsize', 'local_slxdhelpdesk', display_size($maxbytes));
        }
        if (!in_array(self::detect_mimetype($path), self::ALLOWED_MIMETYPES, true)) {
            return get_string('error_attachmenttype', 'local_slxdhelpdesk');
        }
        return null;
    }

    /**
     * MIME type of a file, detected from its content (not from its name).
     *
     * @param string $path
     * @return string
     */
    public static function detect_mimetype(string $path): string {
        return (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
    }

    /**
     * Uploaded attachment, if any.
     *
     * @return array{filename: string, mimetype: string, content: string}|null
     */
    public function get_attachment(): ?array {
        $filename = $this->get_new_filename('attachment');
        if (!$filename) {
            return null;
        }
        $path = $_FILES['attachment']['tmp_name'];
        return [
            'filename' => $filename,
            'mimetype' => self::detect_mimetype($path),
            'content' => (string) file_get_contents($path),
        ];
    }
}
