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

use local_slxdhelpdesk\local\payload_builder;
use local_slxdhelpdesk\local\submission;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(payload_builder::class)]
#[CoversClass(submission::class)]
/**
 * Tests for the submission and the bodies of the Zammad requests.
 *
 * @package    local_slxdhelpdesk
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_slxdhelpdesk\local\payload_builder
 * @covers \local_slxdhelpdesk\local\submission
 */
final class payload_builder_test extends \advanced_testcase {
    /**
     * Form data as sent by the form.
     *
     * @param array $extra extra fields
     * @return \stdClass
     */
    private function form_data(array $extra = []): \stdClass {
        return (object) ($extra + [
            'querytype' => 'no_puedo_acceder',
            'subject' => '  I cannot log in  ',
            'description' => "The password reset email does not arrive.\nWhat can I do?",
        ]);
    }

    public function test_ticket_without_session(): void {
        $this->resetAfterTest();
        $submission = submission::create(
            $this->form_data(['name' => ' Ana Pérez ', 'email' => ' ana@example.com ']),
            null,
            'https://moodle.example.com/login/index.php',
            null,
            'Mozilla/5.0 (Test)'
        );

        $this->assertSame([
            'email' => 'ana@example.com',
            'login' => 'ana@example.com',
            'firstname' => 'Ana Pérez',
            'lastname' => '',
            'roles' => ['Customer'],
        ], payload_builder::customer($submission));

        $ticket = payload_builder::ticket($submission, 'Support', 'tipo_consulta');
        $this->assertSame([
            'title' => 'I cannot log in',
            'group' => 'Support',
            'customer_id' => 'guess:ana@example.com',
            'article' => [
                'subject' => 'I cannot log in',
                'body' => "The password reset email does not arrive.\nWhat can I do?",
                'content_type' => 'text/plain',
                'type' => 'web',
                'sender' => 'Customer',
                'internal' => false,
            ],
            'tipo_consulta' => 'no_puedo_acceder',
            'moodle_pageurl' => 'https://moodle.example.com/login/index.php',
            'user_agent' => 'Mozilla/5.0 (Test)',
        ], $ticket);
        // The priority is left to the Zammad triggers.
        $this->assertArrayNotHasKey('priority', $ticket);
        $this->assertArrayNotHasKey('priority_id', $ticket);
    }

    public function test_ticket_with_session(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user([
            'firstname' => 'Luis', 'lastname' => 'García', 'email' => 'luis@example.com', 'username' => 'lgarcia',
        ]);
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Digital skills']);
        // Name and email of the form are ignored: the ones of the account are used.
        $submission = submission::create(
            $this->form_data(['name' => 'Someone else', 'email' => 'other@example.com', 'querytype' => 'diploma']),
            $user,
            'https://moodle.example.com/course/view.php?id=' . $course->id,
            $course,
            str_repeat('a', 1200)
        );
        $submission->attachment = ['filename' => 'shot.png', 'mimetype' => 'image/png', 'content' => 'PNGDATA'];

        $customer = payload_builder::customer($submission);
        $this->assertSame('luis@example.com', $customer['email']);
        $this->assertSame('Luis', $customer['firstname']);
        $this->assertSame('García', $customer['lastname']);

        $ticket = payload_builder::ticket($submission, 'Support', 'query_type');
        $this->assertSame('guess:luis@example.com', $ticket['customer_id']);
        $this->assertSame('diploma', $ticket['query_type']);
        $this->assertSame((string) $user->id, $ticket['moodle_userid']);
        $this->assertSame('lgarcia', $ticket['moodle_username']);
        $this->assertSame((new \moodle_url('/user/profile.php', ['id' => $user->id]))->out(false), $ticket['moodle_profileurl']);
        $this->assertSame('https://moodle.example.com/course/view.php?id=' . $course->id, $ticket['moodle_pageurl']);
        $this->assertSame('Digital skills (id ' . $course->id . ')', $ticket['moodle_course']);
        $this->assertSame(1000, \core_text::strlen($ticket['user_agent']));
        $this->assertSame([[
            'filename' => 'shot.png',
            'data' => base64_encode('PNGDATA'),
            'mime-type' => 'image/png',
        ]], $ticket['article']['attachments']);
    }

    public function test_ticket_without_attribute(): void {
        $submission = submission::create($this->form_data(['name' => 'Ana', 'email' => 'ana@example.com']), null);
        $ticket = payload_builder::ticket($submission, 'Support', '');
        $this->assertArrayNotHasKey('tipo_consulta', $ticket);
        $this->assertArrayNotHasKey('', $ticket);
        // Without context, no Moodle attribute is sent.
        $this->assertSame(['title', 'group', 'customer_id', 'article'], array_keys($ticket));
    }
}
