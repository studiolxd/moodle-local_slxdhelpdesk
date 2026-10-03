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

use local_slxdhelpdesk\local\antispam;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * Tests for the anti-spam checks.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_slxdhelpdesk\local\antispam
 */
#[CoversClass(antispam::class)]
final class antispam_test extends \advanced_testcase {
    public function test_honeypot(): void {
        $this->assertFalse(antispam::is_honeypot_filled(''));
        $this->assertFalse(antispam::is_honeypot_filled('   '));
        $this->assertTrue(antispam::is_honeypot_filled('https://spam.example.com'));
    }

    public function test_minimum_time(): void {
        $this->resetAfterTest();
        $antispam = new antispam(5, 5);
        $this->assertTrue($antispam->is_too_fast(1000, 1002));
        $this->assertFalse($antispam->is_too_fast(1000, 1005));
        // Unknown start (for example, the session expired): treated as too fast.
        $this->assertTrue($antispam->is_too_fast(0, 1005));
        // Disabled.
        $this->assertFalse((new antispam(5, 0))->is_too_fast(0, 1000));
    }

    public function test_keys_are_hashed(): void {
        $keys = antispam::keys(0, '192.0.2.10', 'abcdef');
        $this->assertCount(2, $keys);
        $this->assertStringNotContainsString('192.0.2.10', implode(' ', $keys));
        $this->assertStringNotContainsString('abcdef', implode(' ', $keys));
        $this->assertSame(['u42'], antispam::keys(42, '', ''));
        // Same IP, different session: they share the IP key.
        $this->assertSame($keys[0], antispam::keys(0, '192.0.2.10', 'other')[0]);
    }

    public function test_rate_limit(): void {
        $this->resetAfterTest();
        $antispam = new antispam(2, 5);
        $now = 100000;
        $first = antispam::keys(0, '192.0.2.10', 'session1');

        $this->assertFalse($antispam->is_rate_limited($first, $now));
        $antispam->record($first, $now);
        $this->assertFalse($antispam->is_rate_limited($first, $now + 10));
        $antispam->record($first, $now + 10);
        $this->assertTrue($antispam->is_rate_limited($first, $now + 20));

        // A new session from the same IP address is limited too.
        $this->assertTrue($antispam->is_rate_limited(antispam::keys(0, '192.0.2.10', 'session2'), $now + 20));
        // Another IP address and session is not.
        $this->assertFalse($antispam->is_rate_limited(antispam::keys(0, '192.0.2.11', 'session3'), $now + 20));
        // After the window, the old submissions no longer count.
        $this->assertFalse($antispam->is_rate_limited($first, $now + antispam::WINDOW + 11));
        // Disabled.
        $this->assertFalse((new antispam(0, 5))->is_rate_limited($first, $now + 20));
    }
}
