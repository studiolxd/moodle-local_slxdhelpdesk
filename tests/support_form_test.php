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

use local_slxdhelpdesk\form\support_form;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the checks of the attachment of the support form.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_slxdhelpdesk\form\support_form
 */
#[CoversClass(support_form::class)]
final class support_form_test extends \advanced_testcase {
    /**
     * Writes a temporary file.
     *
     * @param string $content
     * @return string path
     */
    private function file(string $content): string {
        $path = make_request_directory() . '/upload';
        file_put_contents($path, $content);
        return $path;
    }

    public function test_attachment_types(): void {
        $png = $this->file(file_get_contents(__DIR__ . '/fixtures/screenshot.png'));
        $pdf = $this->file("%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
        $text = $this->file("Not an image\n");
        // A PHP file renamed to .png is detected by its content.
        $php = $this->file("<?php echo 'x';\n");

        $this->assertSame('image/png', support_form::detect_mimetype($png));
        $this->assertNull(support_form::validate_attachment($png, 1048576));
        $this->assertNull(support_form::validate_attachment($pdf, 1048576));
        $this->assertSame(
            get_string('error_attachmenttype', 'local_slxdhelpdesk'),
            support_form::validate_attachment($text, 1048576)
        );
        $this->assertSame(
            get_string('error_attachmenttype', 'local_slxdhelpdesk'),
            support_form::validate_attachment($php, 1048576)
        );
    }

    public function test_attachment_size(): void {
        $png = $this->file(file_get_contents(__DIR__ . '/fixtures/screenshot.png'));
        $this->assertSame(
            get_string('error_attachmentsize', 'local_slxdhelpdesk', display_size(10)),
            support_form::validate_attachment($png, 10)
        );
    }
}
