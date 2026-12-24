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
 * Unit tests for the plugin renderer, covering file URLs, formatted content, times and notifications.
 *
 * @package    local_mail
 * @copyright  2023-2025 Proyecto UNIMOODLE, Albert Gasset
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_mail\output\renderer
 */
final class output_renderer_test extends test\testcase {
    public function test_file_url(): void {
        global $CFG;

        $generator = self::getDataGenerator();
        $user = new user($generator->create_user());
        self::setUser($user->id);
        $course = new course($generator->create_course());
        $data = message_data::new($course, $user);
        $file = self::create_draft_file($data->draftitemid, 'file.txt', 'File content');
        $context = \context_user::instance($user->id);

        $renderer = \local_mail\output\renderer::get_instance();

        $expected = "$CFG->wwwroot/pluginfile.php/$context->id/user/draft/$data->draftitemid/file.txt";
        self::assertEquals($expected, $renderer->file_url($file));
    }

    public function test_file_icon_url(): void {
        global $CFG;

        $generator = self::getDataGenerator();
        $user = new user($generator->create_user());
        self::setUser($user->id);
        $course = new course($generator->create_course());
        $data = message_data::new($course, $user);
        $file1 = self::create_draft_file($data->draftitemid, 'file1.txt', 'File content');
        $file2 = self::create_draft_file($data->draftitemid, 'file2.html', 'File content');

        $renderer = \local_mail\output\renderer::get_instance();

        $size = $CFG->branch >= 403 ? null : 24; // Size is deprecated since Moodle 4.3.
        self::assertEquals($renderer->image_url(file_extension_icon('file1.txt', $size)), $renderer->file_icon_url($file1));
        self::assertEquals($renderer->image_url(file_extension_icon('file2.html', $size)), $renderer->file_icon_url($file2));
    }

    public function test_formatted_message_content(): void {
        $renderer = \local_mail\output\renderer::get_instance();
        $generator = self::getDataGenerator();
        $course = new course($generator->create_course());
        $user = new user($generator->create_user());
        $data = message_data::new($course, $user);
        $data->subject = 'Subject';
        $data->content = '<p>@@PLUGINFILE@@/file.txt</p>';
        self::create_draft_file($data->draftitemid, 'file.txt', 'File content');
        $message = message::create($data);

        $result = $renderer->formatted_message_content($message);

        $context = $message->course->get_context();
        $fileurl = new \moodle_url("/pluginfile.php/$context->id/local_mail/message/$message->id/file.txt");
        $filelink = '<a href="' . $fileurl->out() . '" class="_blanktarget">' . $fileurl->out(false) . '</a>';
        self::assertEquals("<p>$filelink</p>", $result);
    }

    public function test_formatted_time(): void {
        $generator = self::getDataGenerator();
        $user = new user($generator->create_user());
        self::setUser($user->id);

        $tz = \core_date::get_user_timezone();

        $renderer = \local_mail\output\renderer::get_instance();

        $now = new \DateTime('2021-10-11 12:13:14', new \DateTimeZone($tz));

        // Today.
        $date = new \DateTime('2021-10-11 01:02:03', new \DateTimeZone($tz));
        $shorttime = userdate($date->getTimestamp(), get_string('strftimetime', 'langconfig'));
        $fulltime = userdate($date->getTimestamp(), get_string('strftimedatetime', 'langconfig'));
        self::assertEquals($shorttime, $renderer->formatted_time($date->getTimestamp(), false, $now->getTimestamp()));
        self::assertEquals($fulltime, $renderer->formatted_time($date->getTimestamp(), true, $now->getTimestamp()));

        // Yesterday.
        $date = new \DateTime('2021-10-10 23:59:58', new \DateTimeZone($tz));
        $shorttime = userdate($date->getTimestamp(), get_string('strftimedateshortmonthabbr', 'langconfig'));
        $fulltime = userdate($date->getTimestamp(), get_string('strftimedatetime', 'langconfig'));
        self::assertEquals($shorttime, $renderer->formatted_time($date->getTimestamp(), false, $now->getTimestamp()));
        self::assertEquals($fulltime, $renderer->formatted_time($date->getTimestamp(), true, $now->getTimestamp()));

        // Previous year.
        $date = new \DateTime('2020-12-31 23:59:58', new \DateTimeZone($tz));
        $shorttime = userdate($date->getTimestamp(), get_string('strftimedatefullshort', 'langconfig'));
        $fulltime = userdate($date->getTimestamp(), get_string('strftimedatetime', 'langconfig'));
        self::assertEquals($shorttime, $renderer->formatted_time($date->getTimestamp(), false, $now->getTimestamp()));
        self::assertEquals($fulltime, $renderer->formatted_time($date->getTimestamp(), true, $now->getTimestamp()));

        // Future.
        $date = new \DateTime('2021-10-11 12:13:15', new \DateTimeZone($tz));
        $shorttime = userdate($date->getTimestamp(), get_string('strftimedatefullshort', 'langconfig'));
        $fulltime = userdate($date->getTimestamp(), get_string('strftimedatetime', 'langconfig'));
        self::assertEquals($shorttime, $renderer->formatted_time($date->getTimestamp(), false, $now->getTimestamp()));
        self::assertEquals($fulltime, $renderer->formatted_time($date->getTimestamp(), true, $now->getTimestamp()));
    }

    public function test_notification(): void {
        global $SITE;

        $generator = self::getDataGenerator();
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $user3 = new user($generator->create_user());
        $user4 = new user($generator->create_user());
        $user5 = new user($generator->create_user());
        $course = new course($generator->create_course());
        $data = message_data::new($course, $user1);
        $data->to = [$user2];
        $data->cc = [$user3, $user4];
        $data->bcc = [$user5];
        $data->subject = 'Subject';
        $data->content = '<p>Content</p>';
        self::create_draft_file($data->draftitemid, 'file1.txt', 'File content');
        self::create_draft_file($data->draftitemid, 'file2.html', 'File content');
        $message = message::create($data);
        $message->send(time());
        $url = new \moodle_url('local/mail/view.php', ['t' => 'inbox', 'm' => $message->id]);

        $renderer = \local_mail\output\renderer::get_instance();
        $notification = $renderer->notification($message, $user2);

        self::assertEquals($course->id, $notification->courseid);
        self::assertEquals('local_mail', $notification->component);
        self::assertEquals('mail', $notification->name);
        self::assertEquals($user1->id, $notification->userfrom);
        self::assertEquals($user2->id, $notification->userto);
        self::assertEquals(output\strings::get('notificationsubject', $SITE->shortname), $notification->subject);
        self::assertStringContainsString($url->out(false), $notification->fullmessage);
        self::assertStringContainsString($course->fullname, $notification->fullmessage);
        self::assertStringContainsString($user1->fullname(), $notification->fullmessage);
        self::assertStringContainsString($renderer->formatted_time($message->time), $notification->fullmessage);
        self::assertStringContainsString('Subject', $notification->fullmessage);
        self::assertStringContainsString('Content', $notification->fullmessage);
        self::assertStringNotContainsString('<p>', $notification->fullmessage);
        self::assertStringContainsString('file1.txt', $notification->fullmessagehtml);
        self::assertStringContainsString('file2.html', $notification->fullmessagehtml);
        self::assertEquals(FORMAT_PLAIN, $notification->fullmessageformat);
        self::assertStringContainsString($url->out(true), $notification->fullmessagehtml);
        self::assertStringContainsString($course->fullname, $notification->fullmessagehtml);
        self::assertStringContainsString($user1->fullname(), $notification->fullmessagehtml);
        self::assertStringContainsString($renderer->formatted_time($message->time), $notification->fullmessagehtml);
        self::assertStringContainsString('Subject', $notification->fullmessagehtml);
        self::assertStringContainsString('<p>Content</p>', $notification->fullmessagehtml);
        self::assertStringContainsString('file1.txt', $notification->fullmessagehtml);
        self::assertStringContainsString('file2.html', $notification->fullmessagehtml);
        self::assertEquals(1, $notification->notification);
        $a = ['user' => $user1->fullname(), 'course' => $course->fullname];
        self::assertEquals(output\strings::get('notificationsmallmessage', $a), $notification->smallmessage);
        $contexturl = new \moodle_url('/local/mail/view.php', ['t' => 'inbox', 'm' => $message->id]);
        self::assertEquals($contexturl->out(false), $notification->contexturl);
        self::assertEquals('Subject', $notification->contexturlname);
    }

    public function test_svelte_script(): void {
        global $CFG, $PAGE, $OUTPUT;

        $PAGE->set_url(new \moodle_url('/local/mail/view.php'));

        $renderer = \local_mail\output\renderer::get_instance();

        // Head not written.

        $html = $renderer->svelte_script('src/view.ts');
        $head = $OUTPUT->standard_head_html();

        $url = preg_quote($CFG->wwwroot . '/local/mail/svelte/build/', '/') . 'view-[\w-]+\.js';
        $pattern = '/^<script type="module" src="' . $url . '"><\/script>\s*$/';
        self::assertMatchesRegularExpression($pattern, $html);

        $url = preg_quote($CFG->wwwroot . '/local/mail/svelte/build/', '/') . 'view-[\w-]+\.css';
        $pattern = '/<link rel="stylesheet" type="text\/css" href="' . $url . '" \/>/';
        self::assertMatchesRegularExpression($pattern, $head);

        // Head already written.

        $html = $renderer->svelte_script('src/view.ts');

        $jsurl = preg_quote($CFG->wwwroot . '/local/mail/svelte/build/', '/') . 'view-[\w-]+\.js';
        $cssurl = preg_quote($CFG->wwwroot . '/local/mail/svelte/build/', '/') . 'view-[\w-]+\.css';
        $pattern = '/^<link rel="stylesheet" href="' . $cssurl . '">\s*<script type="module" src="' . $jsurl . '"><\/script>\s*$/';
        self::assertMatchesRegularExpression($pattern, $html);

        // Invalid script name.

        try {
            $renderer->svelte_script('src/inexistent.ts');
            self::fail();
        } catch (\moodle_exception $e) {
            self::assertEquals('codingerror', $e->errorcode);
        }

        // Developement server.

        set_config('local_mail_devserver', 'http://localhost:5173');
        $url = preg_quote('http://localhost:5173/src/view.ts', '/');
        $pattern = '/^<script type="module" src="' . $url . '"><\/script>\s*$/';
        $result = $renderer->svelte_script('src/view.ts');
        self::assertMatchesRegularExpression($pattern, $result);
    }

    public function test_mailbox_view(): void {
        global $PAGE;

        $PAGE->set_url(new \moodle_url('/local/mail/view.php'));
        $renderer = \local_mail\output\renderer::get_instance();
        $text = '</script><script>alert("x")</script> & \'';

        $html = $renderer->mailbox_view(['userid' => 2, 'strings' => ['pluginname' => $text]]);

        self::assertStringStartsWith('<div id="local-mail-view"></div>', $html);
        // One script element, which the data cannot close, and the data decodes back intact.
        self::assertEquals(1, substr_count($html, '</script>'));
        self::assertStringNotContainsString('<script>alert', $html);
        self::assertEquals(1, preg_match('/<script>window\.local_mail_view_data = (.*);<\/script>/', $html, $matches));
        self::assertEquals(['userid' => 2, 'strings' => ['pluginname' => $text]], json_decode($matches[1], true));
        foreach (['<', '>', '&', "'"] as $char) {
            self::assertStringNotContainsString($char, $matches[1], "Unescaped $char");
        }
        // Quotes inside a value are escaped too; the ones around keys and values are JSON's own.
        self::assertStringContainsString('alert(\\u0022x\\u0022)', $matches[1]);
    }

    public function test_notification_uses_the_recipient_locale(): void {
        global $CFG, $DB, $SESSION;

        $this->install_language('xx', 'Correio de {$a}');
        $generator = self::getDataGenerator();
        $sender = $generator->create_user(['timezone' => 'America/Sao_Paulo', 'lang' => 'en']);
        $recipient = $generator->create_user(['timezone' => 'Europe/Lisbon']);
        $local = $generator->create_user(['timezone' => '99']);
        // The language of an account outlives the pack it was chosen from.
        $DB->set_field('user', 'lang', 'xx', ['id' => $recipient->id]);
        $DB->set_field('user', 'lang', 'missing', ['id' => $local->id]);
        self::assertTrue(get_string_manager()->translation_exists('xx', false));
        self::assertFalse(get_string_manager()->translation_exists('missing', false));
        $course = new course($generator->create_course());
        $data = message_data::new($course, new user($sender));
        $data->to = [new user($recipient), new user($local)];
        $data->subject = 'Subject';
        $message = message::create($data);
        // Three hours apart in July.
        $time = make_timestamp(2026, 7, 10, 10, 0, 0, 'America/Sao_Paulo');
        $message->send($time);
        self::setUser($sender);
        $renderer = \local_mail\output\renderer::get_instance();
        $date = fn(string $timezone): string => userdate($time, get_string('strftimedatetime', 'langconfig'), $timezone);
        self::assertNotEquals($date('Europe/Lisbon'), $date('America/Sao_Paulo'));

        $notification = $renderer->notification($message, new user($recipient));

        self::assertStringContainsString($date('Europe/Lisbon'), $notification->fullmessage);
        self::assertStringContainsString($date('Europe/Lisbon'), $notification->fullmessagehtml);
        self::assertStringNotContainsString($date('America/Sao_Paulo'), $notification->fullmessage);
        self::assertStringStartsWith('Correio de ', $notification->subject);
        // The language of the sender's request is back.
        self::assertTrue(empty($SESSION->forcelang));
        self::assertEquals('en', current_language());

        // The time zone of the server and the default language, for a recipient with neither of
        // their own, and the control for the subject.
        $notification = $renderer->notification($message, new user($local));
        self::assertStringContainsString($date($CFG->timezone), $notification->fullmessage);
        self::assertStringStartsNotWith('Correio de ', $notification->subject);

        // What a caller that notifies many has already read is used as it is.
        $locales = \local_mail\output\renderer::recipient_locales([$recipient->id, $local->id]);
        self::assertEqualsCanonicalizing([$recipient->id, $local->id], array_keys($locales));
        $notification = $renderer->notification($message, new user($local), $locales[$recipient->id]);
        self::assertStringContainsString($date('Europe/Lisbon'), $notification->fullmessage);
    }

    /**
     * Installs a language pack that translates the subject of the notifications.
     *
     * @param string $lang Code of the language.
     * @param string $subject Text of the string notificationsubject.
     */
    private function install_language(string $lang, string $subject): void {
        global $CFG;

        $directory = make_writable_directory("$CFG->langotherroot/$lang");
        file_put_contents("$directory/langconfig.php", "<?php\n\$string['thislanguage'] = 'Test';\n");
        file_put_contents("$directory/local_mail.php", "<?php\n\$string['notificationsubject'] = '$subject';\n");
        get_string_manager()->reset_caches();
    }
}
