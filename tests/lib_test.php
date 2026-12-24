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

/*
 * SPDX-FileCopyrightText: 2023-2024 Proyecto UNIMOODLE <direccion.area.estrategia.digital@uva.es>
 * SPDX-FileCopyrightText: 2024-2026 Albert Gasset <albertgasset@fsfe.org>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail;

/**
 * Unit tests for the plugin file serving and navbar output callbacks.
 *
 * @package    local_mail
 * @copyright  2023-2025 Proyecto UNIMOODLE, Albert Gasset
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_mail_pluginfile
 * @covers \local_mail_render_navbar_output
 * @runTestsInSeparateProcesses
 */
final class lib_test extends test\testcase {
    public function test_pluginfile(): void {
        $generator = $this->getDataGenerator();
        $course = new course($generator->create_course());
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $user3 = new user($generator->create_user());
        $user4 = new user($generator->create_user());
        $generator->enrol_user($user1->id, $course->id);
        $generator->enrol_user($user2->id, $course->id);
        $generator->enrol_user($user3->id, $course->id);
        $generator->enrol_user($user4->id, $course->id);
        $data = message_data::new($course, $user1);
        $data->to = [$user2];
        $data->subject = 'Subject';
        self::create_draft_file($data->draftitemid, 'file1.txt', 'File 1');
        $message1 = message::create($data);
        $message1->send(time());
        $data = message_data::reply($message1, $user2, false);
        $data->to = [$user1, $user3];
        self::create_draft_file($data->draftitemid, 'file2.txt', 'File 2');
        $message2 = message::create($data);
        $message2->send(time());
        $data = message_data::new($course, $user1);
        $data->to = [$user2];
        self::create_draft_file($data->draftitemid, 'file3.txt', 'File 3');
        $message3 = message::create($data);

        // User can view attachments.
        self::setUser($user2->id);
        $result = local_mail_pluginfile(null, null, $course->get_context(), 'message', [$message1->id, 'file1.txt'], null);
        self::assertInstanceOf('\stored_file', $result);
        self::assertEquals($course->get_context()->id, $result->get_contextid());
        self::assertEquals('local_mail', $result->get_component());
        self::assertEquals('message', $result->get_filearea());
        self::assertEquals($message1->id, $result->get_itemid());
        self::assertEquals('/', $result->get_filepath());
        self::assertEquals('file1.txt', $result->get_filename());
        self::assertEquals('File 1', $result->get_content());

        // User can view attachments.
        self::setUser($user3->id);
        $result = local_mail_pluginfile(null, null, $course->get_context(), 'message', [$message1->id, 'file1.txt'], null);
        self::assertNotFalse($result);

        // User cannot view message.
        self::setUser($user4->id);
        $result = local_mail_pluginfile(null, null, $course->get_context(), 'message', [$message1->id, 'file1.txt'], null);
        self::assertFalse($result);

        // User cannot view draft.
        self::setUser($user2->id);
        $result = local_mail_pluginfile(null, null, $course->get_context(), 'message', [$message3->id, 'file3.txt'], null);
        self::assertFalse($result);

        // Inexistent message.
        self::setUser($user2->id);
        $result = local_mail_pluginfile(null, null, $course->get_context(), 'message', [$message1->id, 'file2.txt'], null);
        self::assertFalse($result);

        // Inexistent message.
        self::setUser($user2->id);
        $result = local_mail_pluginfile(null, null, $course->get_context(), 'message', [-1, 'file1.txt'], null);
        self::assertFalse($result);

        // Not installed.
        unset_config('version', 'local_mail');
        self::setUser($user2->id);
        $result = local_mail_pluginfile(null, null, $course->get_context(), 'message', [$message1->id, 'file1.txt'], null);
        self::assertFalse($result);
    }

    public function test_render_navbar_output_writes_no_cache(): void {
        global $CFG, $DB, $PAGE;

        $generator = $this->getDataGenerator();
        $user = new user($generator->create_user());
        $count = 15;
        for ($i = 0; $i < $count; $i++) {
            $generator->enrol_user($user->id, $generator->create_course()->id);
        }

        // Cache statistics are recorded only under perfdebug, by cache instances made after it is set.
        $CFG->perfdebug = 15;
        \cache_factory::instance()->reset_cache_instances();
        $sets = function (): int {
            $stats = \cache_helper::get_stats()['local_mail/courses']['stores'] ?? [];
            return (int) array_sum(array_column($stats, 'sets'));
        };

        $PAGE->set_url(new \moodle_url('/course/index.php'));
        $output = new \core_renderer($PAGE, RENDERER_TARGET_GENERAL);
        self::setUser($user->id);
        local_mail_render_navbar_output($output);

        $before = $sets();
        $reads = $DB->perf_get_reads();
        $result = local_mail_render_navbar_output($output);

        self::assertStringContainsString('id="local-mail-navbar"', $result);
        self::assertSame(0, $sets() - $before);
        self::assertSame(1, $DB->perf_get_reads() - $reads);

        // The control: the list of courses writes one entry per course, and the counter sees it.
        course::get_by_user($user);
        self::assertSame($count + 3, $sets() - $before);
    }

    public function test_render_navbar_output(): void {
        global $PAGE;

        $generator = $this->getDataGenerator();
        $course1 = new course($generator->create_course());
        $course2 = new course($generator->create_course());
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $generator->enrol_user($user1->id, $course1->id);
        $generator->enrol_user($user1->id, $course2->id);
        $data = message_data::new($course1, $user1);
        $data->to = [$user2];
        $data->subject = 'Subject';
        $message1 = message::create($data);
        $message1->send(time());
        $data = message_data::new($course1, $user2);
        $data->to = [$user1];
        $data->subject = 'Subject';
        $message2 = message::create($data);
        $message2->send(time());
        $data = message_data::new($course1, $user1);
        message::create($data);

        $PAGE->set_course(get_course($course1->id));
        $output = new \core_renderer($PAGE, RENDERER_TARGET_GENERAL);

        // View page.

        $PAGE->set_url(new \moodle_url('/local/mail/view.php'));
        self::setUser($user1->id);

        $result = local_mail_render_navbar_output($output);

        self::assertStringContainsString('<div class="popover-region" id="local-mail-navbar">', $result);
        self::assertStringNotContainsString('<script>', $result);
        self::assertStringNotContainsString('local-mail-navbar-count', $result);
        self::assertStringNotContainsString('local_mail_navbar_data', $result);
        self::assertStringNotContainsString('src/navigation.ts', $result);
        // The mailbox shows its own counts and drops the one other pages keep.
        $calls = $this->navbar_calls();
        self::assertStringContainsString("amd.forget($user1->id)", $calls);
        self::assertStringNotContainsString('amd.init(', $calls);

        // Course page.

        $PAGE = new \moodle_page();
        $PAGE->set_course(get_course($course1->id));
        $output = new \core_renderer($PAGE, RENDERER_TARGET_GENERAL);
        $PAGE->set_url(new \moodle_url('/course/view.php', ['id' => $course1->id]));
        self::setUser($user1->id);

        $result = local_mail_render_navbar_output($output);

        self::assertStringContainsString('<div class="popover-region" id="local-mail-navbar">', $result);
        self::assertStringContainsString('local-mail-navbar-count', $result);
        self::assertStringContainsString('hidden="hidden"', $result);
        self::assertStringContainsString('fa-envelope-o', $result);
        self::assertStringContainsString('/local/mail/view.php?t=inbox', $result);
        self::assertStringNotContainsString('local_mail_navbar_data', $result);
        self::assertStringNotContainsString('src/navigation.ts', $result);
        self::assertStringNotContainsString('<script>', $result);
        // The count is kept under the id of the user, as the storage outlives a login.
        $calls = $this->navbar_calls();
        self::assertStringContainsString("amd.init($user1->id)", $calls);
        self::assertStringNotContainsString('amd.forget(', $calls);

        // User has no courses.

        self::setUser($user2->id);

        $result = local_mail_render_navbar_output($output);

        self::assertEquals('', $result);

        // User not logged in.

        self::setUser(null);

        $result = local_mail_render_navbar_output($output);

        self::assertEquals('', $result);

        // Not installed.

        unset_config('version', 'local_mail');
        self::setUser($user1->id);

        $result = local_mail_render_navbar_output($output);

        self::assertEquals('', $result);
    }

    /**
     * Returns the calls of the current page to the module of the navbar.
     *
     * @return string JavaScript code.
     */
    private function navbar_calls(): string {
        global $PAGE;

        $property = new \ReflectionProperty($PAGE->requires, 'amdjscode');
        $calls = array_filter($property->getValue($PAGE->requires), fn($code) => str_contains($code, 'local_mail/navbar'));

        return implode("\n", $calls);
    }
}
