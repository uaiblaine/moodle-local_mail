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
 * Unit tests for the event observers: deleting a course purges its mail data, and deleting a
 * user removes what was theirs alone.
 *
 * @package    local_mail
 * @copyright  2023-2025 Proyecto UNIMOODLE, Albert Gasset
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_mail\observer
 */
final class observer_test extends test\testcase {
    public function test_course_deleted(): void {
        $generator = self::getDataGenerator();
        $course1 = new course($generator->create_course());
        $course2 = new course($generator->create_course());
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $user3 = new user($generator->create_user());
        $label1 = label::create($user1, 'Label 1');
        $label2 = label::create($user2, 'Label 2');
        $time = make_timestamp(2021, 10, 11, 12, 0);

        // Messages in course to be deleted.

        $data1 = message_data::new($course1, $user1);
        $data1->subject = 'Subject 1';
        $data1->content = 'Content 1';
        $data1->to = [$user2, $user3];
        $data1->time = $time;
        self::create_draft_file($data1->draftitemid, 'file1.txt', 'File 1');
        $message1 = message::create($data1);
        $message1->send($time);
        $message1->set_labels($user2, [$label2]);

        $data2 = message_data::reply($message1, $user2, false);
        $data2->time = $time;
        $message2 = message::create($data2);
        $message2->send($time);

        $data3 = message_data::new($course1, $user3);
        $data3->subject = 'Subject 3';
        $data3->to = [$user1];
        $message3 = message::create($data3);

        // Messages in other course.

        $data4 = message_data::new($course2, $user2);
        $data4->subject = 'Subject 4';
        $data4->content = 'Content 4';
        $data4->to = [$user1];
        $data4->time = $time;
        self::create_draft_file($data4->draftitemid, 'file4.txt', 'File 4');
        $message4 = message::create($data4);
        $message4->send($time);
        $message4->set_labels($user1, [$label1]);

        $course = $course1;
        $context = $course->get_context();

        $fs = get_file_storage();

        delete_course($course->id, false);

        self::assert_record_count(0, 'messages', ['courseid' => $course->id]);
        self::assert_record_count(0, 'message_users', ['courseid' => $course->id]);
        self::assert_record_count(0, 'message_labels', ['courseid' => $course->id]);
        foreach ([$message1, $message2, $message3] as $message) {
            self::assert_record_count(0, 'message_refs', ['messageid' => $message->id]);
            self::assert_record_count(0, 'message_refs', ['reference' => $message->id]);
        }
        self::assert_message($message4);
        self::assert_attachments(['file4.txt' => 'File 4'], $message4);
        self::assertEmpty($fs->get_area_files($context->id, 'local_mail', 'message'));
    }

    public function test_user_deleted(): void {
        global $DB;

        $generator = self::getDataGenerator();
        $course = new course($generator->create_course());
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $user3 = new user($generator->create_user());
        $label = label::create($user2, 'Label');

        // Sent by the user who is deleted, received by them, their draft, another user's draft to them.
        $data = message_data::new($course, $user2);
        $data->to = [$user1];
        $data->subject = 'Sent';
        $sent = message::create($data);
        $sent->send(time());
        $data = message_data::new($course, $user1);
        $data->to = [$user2, $user3];
        $data->subject = 'Received';
        $received = message::create($data);
        $received->send(time());
        $received->set_labels($user2, [$label]);
        $data = message_data::new($course, $user2);
        $data->to = [$user1];
        self::create_draft_file($data->draftitemid, 'file.txt', 'File');
        $owndraft = message::create($data);
        $data = message_data::new($course, $user1);
        $data->to = [$user2, $user3];
        $otherdraft = message::create($data);
        self::assert_attachments(['file.txt' => 'File'], $owndraft);

        delete_user($DB->get_record('user', ['id' => $user2->id]));

        // Nothing of theirs alone is left.
        self::assert_record_count(0, 'messages', ['id' => $owndraft->id]);
        self::assert_attachments([], $owndraft);
        self::assertEquals(0, $DB->count_records('local_mail_labels', ['userid' => $user2->id]));
        self::assertEquals(0, $DB->count_records('local_mail_message_labels', ['labelid' => $label->id]));
        self::assert_record_count(0, 'message_users', ['messageid' => $received->id, 'userid' => $user2->id]);
        self::assert_record_count(0, 'message_users', ['messageid' => $otherdraft->id, 'userid' => $user2->id]);

        // The control: what they sent stays for its recipient, and the other messages for the rest.
        self::assert_record_count(1, 'message_users', ['messageid' => $sent->id, 'userid' => $user2->id]);
        self::assertEquals('Sent', message::get($sent->id)->subject);
        self::assert_record_count(1, 'message_users', ['messageid' => $received->id, 'userid' => $user3->id]);
        self::assert_record_count(1, 'message_users', ['messageid' => $otherdraft->id, 'userid' => $user3->id]);
    }

    public function test_course_content_deleted(): void {
        global $CFG;
        require_once("$CFG->dirroot/backup/util/includes/restore_includes.php");

        $generator = self::getDataGenerator();
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $messages = [];
        foreach (['emptied', 'enrolmentskept', 'other'] as $name) {
            $course = new course($generator->create_course());
            $data = message_data::new($course, $user1);
            $data->to = [$user2];
            $data->subject = "Subject $name";
            self::create_draft_file($data->draftitemid, 'file.txt', 'File');
            $messages[$name] = message::create($data);
            $messages[$name]->send(time());
        }

        \restore_dbops::delete_course_content($messages['emptied']->course->id);
        \restore_dbops::delete_course_content(
            $messages['enrolmentskept']->course->id,
            ['keep_roles_and_enrolments' => 1, 'keep_groups_and_groupings' => 1],
        );

        // The mail stays for its participants and no longer announces the file core deleted.
        $message = message::get($messages['emptied']->id);
        self::assertEquals('Subject emptied', $message->subject);
        self::assertTrue($message->has_recipient($user2));
        self::assertSame(0, $message->attachments);
        self::assert_attachments([], $message);

        // The controls: a course whose files core kept, and a course nobody emptied.
        foreach (['enrolmentskept', 'other'] as $name) {
            $message = message::get($messages[$name]->id);
            self::assertSame(1, $message->attachments, $name);
            self::assert_attachments(['file.txt' => 'File'], $message);
        }
    }

    public function test_user_deleted_lets_go_of_sent_messages(): void {
        global $DB;

        $generator = self::getDataGenerator();
        $course = new course($generator->create_course());
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $messages = [];
        foreach (['held', 'erased'] as $name) {
            $data = message_data::new($course, $user1);
            $data->to = [$user2];
            $data->subject = $name;
            $messages[$name] = message::create($data);
            $messages[$name]->send(time());
        }
        $messages['erased']->set_deleted($user1, message::DELETED_CONTENT);
        $data = message_data::new($course, $user2);
        $data->to = [$user1];
        $data->subject = 'Of somebody else';
        $other = message::create($data);
        $other->send(time());

        delete_user($DB->get_record('user', ['id' => $user1->id]));

        $deleted = fn(message $message, user $user): int => (int) $DB->get_field(
            'local_mail_message_users',
            'deleted',
            ['messageid' => $message->id, 'userid' => $user->id],
            MUST_EXIST
        );
        self::assertSame(message::DELETED_FOREVER, $deleted($messages['held'], $user1));
        // An erasure is not undone, the recipient keeps the message, other senders are untouched.
        self::assertSame(message::DELETED_CONTENT, $deleted($messages['erased'], $user1));
        self::assertSame(message::NOT_DELETED, $deleted($messages['held'], $user2));
        self::assertSame(message::NOT_DELETED, $deleted($other, $user2));
        self::assertEquals('held', message::get($messages['held']->id)->subject);
    }

    public function test_user_deleted_with_a_draft_whose_course_is_gone(): void {
        global $DB;

        // PHPUnit's own transaction would hide one left open, and hold the event back.
        $this->preventResetByRollback();

        $generator = self::getDataGenerator();
        $course = new course($generator->create_course());
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $data = message_data::new($course, $user1);
        $data->to = [$user2];
        $draft = message::create($data);
        $label = label::create($user1, 'Label');
        $DB->delete_records('course', ['id' => $course->id]);
        self::assertFalse($DB->is_transaction_started());

        delete_user($DB->get_record('user', ['id' => $user1->id]));

        self::assertFalse($DB->is_transaction_started());
        self::assert_record_count(0, 'messages', ['id' => $draft->id]);
        self::assert_record_count(0, 'message_users', ['messageid' => $draft->id]);
        self::assertFalse($DB->record_exists('local_mail_labels', ['id' => $label->id]));
    }

    public function test_user_deleted_failure_leaves_no_open_transaction(): void {
        global $DB;

        $this->preventResetByRollback();

        $generator = self::getDataGenerator();
        $course = new course($generator->create_course());
        $user1 = new user($generator->create_user());
        $user2 = new user($generator->create_user());
        $data = message_data::new($course, $user1);
        $data->to = [$user2];
        $data->subject = 'Subject';
        $message = message::create($data);
        $message->send(time());
        label::create($user2, 'Label');
        $record = $DB->get_record('user', ['id' => $user2->id]);

        // The table of the last step is missing, so the clean-up fails once the others are done.
        $dbman = $DB->get_manager();
        $errorlog = ini_set('error_log', make_request_directory() . '/error.log');
        $dbman->rename_table(new \xmldb_table('local_mail_labels'), 'local_mail_labels_away');
        try {
            $result = delete_user($record);
            $open = $DB->is_transaction_started();
        } finally {
            if ($DB->is_transaction_started()) {
                $DB->force_transaction_rollback();
            }
            $dbman->rename_table(new \xmldb_table('local_mail_labels_away'), 'local_mail_labels');
            $log = (string) @file_get_contents(ini_get('error_log'));
            ini_set('error_log', $errorlog);
        }

        // Core went on and the event manager reported the exception, which production drops.
        $this->assertDebuggingCalled();
        self::assertTrue($result);
        self::assertFalse($open);
        self::assertStringContainsString("the mail of the deleted user $user2->id was not removed", $log);
        self::assertEquals(1, $DB->get_field('user', 'deleted', ['id' => $user2->id]));
        self::assertTrue($DB->record_exists('local_mail_labels', ['userid' => $user2->id]));
        self::assert_record_count(1, 'message_users', ['messageid' => $message->id, 'userid' => $user2->id]);

        // The control: the same clean-up without the failure.
        observer::user_deleted(\core\event\user_deleted::create([
            'objectid' => $user2->id,
            'relateduserid' => $user2->id,
            'context' => \context_system::instance(),
            'other' => ['username' => 'u', 'email' => 'e', 'idnumber' => '', 'picture' => 0, 'mnethostid' => 1],
        ]));
        self::assertFalse($DB->record_exists('local_mail_labels', ['userid' => $user2->id]));
        self::assert_record_count(0, 'message_users', ['messageid' => $message->id, 'userid' => $user2->id]);
    }
}
