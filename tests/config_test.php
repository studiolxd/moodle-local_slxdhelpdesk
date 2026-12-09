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

use local_slxdhelpdesk\local\config;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(config::class)]
/**
 * Tests for the access to the settings.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_slxdhelpdesk\local\config
 */
final class config_test extends \advanced_testcase {
    public function test_default_query_types(): void {
        $this->assertSame([
            'no_puedo_acceder' => 'I cannot log in',
            'matricula' => 'Enrolment',
            'cursos_contenidos' => 'Courses and content',
            'diploma' => 'Certificate',
            'otra' => 'Other',
        ], config::get_query_types(config::DEFAULT_QUERYTYPES));
    }

    public function test_custom_query_types(): void {
        $raw = "access|Access problems\r\n\n  billing  \nbad value!|Ignored?\notra|  ";
        $this->assertSame([
            'access' => 'Access problems',
            'billing' => 'billing',
            'badvalue' => 'Ignored?',
            'otra' => 'Other',
        ], config::get_query_types($raw));
    }

    public function test_query_types_from_settings(): void {
        $this->resetAfterTest();
        set_config('querytypes', "a|Alpha\nb|Beta", 'local_slxdhelpdesk');
        $this->assertSame(['a' => 'Alpha', 'b' => 'Beta'], config::get_query_types());
    }

    public function test_support_email(): void {
        $this->resetAfterTest();
        set_config('supportemail', 'help@example.com');
        $this->assertSame('help@example.com', config::get_support_email());
        set_config('supportemail', 'not an email');
        $this->assertSame('', config::get_support_email());
    }

    public function test_max_bytes(): void {
        $this->resetAfterTest();
        set_config('maxbytes', 1048576, 'local_slxdhelpdesk');
        $this->assertSame(1048576, config::get_max_bytes());
    }
}
