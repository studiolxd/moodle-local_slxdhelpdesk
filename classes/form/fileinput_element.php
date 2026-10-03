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

require_once($CFG->libdir . '/pear/HTML/QuickForm/input.php');
require_once($CFG->libdir . '/form/templatable_form_element.php');

/**
 * Plain file input for forms that people who are not logged in can send.
 *
 * The file picker of Moodle needs a logged-in user (it stores the file in the user's draft area), and
 * the legacy QuickForm "file" element is not compatible with current PHP versions. This element is a
 * native <input type="file">, read by moodleform from $_FILES, and is rendered inside the standard
 * form row (template core_form/element-static) with a label linked to the input.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fileinput_element extends \HTML_QuickForm_input implements \templatable {
    use \templatable_form_element {
        export_for_template as export_for_template_base;
    }

    /** @var string Element type to register with {@see \MoodleQuickForm::registerElementType()}. */
    public const TYPE = 'local_slxdhelpdesk_fileinput';

    /** @var string Help text shown under the input. */
    private string $info = '';

    /** @var string HTML of the help button, set by {@see \MoodleQuickForm::addHelpButton()}. */
    // phpcs:ignore moodle.NamingConventions.ValidVariableName.MemberNameUnderscore
    public $_helpbutton = '';

    /**
     * Constructor.
     *
     * @param string|null $elementname name of the element
     * @param string|null $elementlabel label
     * @param array|null $attributes HTML attributes; 'info' is the help text shown under the input
     */
    public function __construct($elementname = null, $elementlabel = null, $attributes = null) {
        if (is_array($attributes) && isset($attributes['info'])) {
            $this->info = (string) $attributes['info'];
            unset($attributes['info']);
        }
        parent::__construct($elementname, $elementlabel, $attributes);
        // The row is rendered with the static element template; the input itself is a file input.
        $this->_type = 'static';
    }

    /**
     * Registers the element type in the forms library.
     */
    public static function register(): void {
        \MoodleQuickForm::registerElementType(self::TYPE, __FILE__, self::class);
    }

    /**
     * Help button of the element (set by {@see \MoodleQuickForm::addHelpButton()}).
     *
     * @return string
     */
    public function getHelpButton() { // phpcs:ignore moodle.NamingConventions.ValidFunctionName.LowercaseMethod
        return $this->_helpbutton;
    }

    #[\Override]
    public function export_for_template(\renderer_base $output) {
        $context = $this->export_for_template_base($output);
        $context['html'] = $output->render_from_template('local_slxdhelpdesk/fileinput', [
            'id' => $this->getAttribute('id'),
            'name' => $this->getName(),
            'accept' => (string) $this->getAttribute('accept'),
            'info' => $this->info,
        ]);
        $context['staticlabel'] = false;
        return $context;
    }
}
