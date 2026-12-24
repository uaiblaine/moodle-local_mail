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
 * SPDX-FileCopyrightText: 2025-2026 Albert Gasset <albertgasset@fsfe.org>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_mail\privacy\provider;
use local_mail\output\strings;

/**
 * Unit tests for the privacy provider that exports and deletes user mail data.
 *
 * @package    local_mail
 * @copyright  2025 Albert Gasset
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_mail\privacy\provider
 */
final class privacy_provider_test extends test\testcase {
    public function test_get_metadata(): void {
        global $CFG;

        $xmldbfile = new \xmldb_file("$CFG->dirroot/local/mail/db/install.xml");
        $xmldbfile->loadXMLStructure();
        $expectedtables = [];
        foreach ($xmldbfile->getStructure()->getTables() as $table) {
            $fields = [];
            foreach ($table->getFields() as $field) {
                if ($field->getName() !== 'id') {
                    $fields[] = $field->getName();
                }
            }
            $expectedtables[$table->getName()] = $fields;
        }

        $expectedpreferences = ['local_mail_mailsperpage', 'local_mail_markasread'];
        $expectedsubsystems = ['core_files'];

        $collection = new collection('local_mail');

        provider::get_metadata($collection);

        $tables = [];
        $preferences = [];
        $subsystems = [];
        foreach ($collection->get_collection() as $type) {
            if (is_a($type, \core_privacy\local\metadata\types\database_table::class)) {
                $tables[$type->get_name()] = $type;
            } else if (is_a($type, \core_privacy\local\metadata\types\subsystem_link::class)) {
                $subsystems[$type->get_name()] = $type;
            } else if (is_a($type, \core_privacy\local\metadata\types\user_preference::class)) {
                $preferences[$type->get_name()] = $type;
            }
        }

        self::assertEqualsCanonicalizing(array_keys($expectedtables), array_keys($tables));
        foreach ($tables as $tablename => $table) {
            $expectedstring = "privacy:metadata:$tablename";
            $fields = $table->get_privacy_fields();
            self::assertEquals($expectedstring, $table->get_summary());
            self::assertEqualsCanonicalizing($expectedtables[$tablename], array_keys($fields));
            foreach ($fields as $fieldname => $fieldstring) {
                $expectedstring = "privacy:metadata:$tablename:$fieldname";
                self::assertEquals($expectedstring, $fieldstring);
                self::assert_string_exists($expectedstring);
            }
        }

        self::assertEqualsCanonicalizing($expectedpreferences, array_keys($preferences));
        foreach ($preferences as $name => $preference) {
            $expectedstring = "privacy:metadata:preference:$name";
            self::assertEquals($expectedstring, $preference->get_summary());
            self::assert_string_exists($expectedstring);
        }
        self::assertEqualsCanonicalizing($expectedsubsystems, array_keys($subsystems));
        foreach ($subsystems as $name => $subsystem) {
            $expectedstring = "privacy:metadata:$name";
            self::assertEquals($expectedstring, $subsystem->get_summary());
            self::assert_string_exists($expectedstring);
        }
    }

    public function test_get_contexts_for_userid(): void {
        ['users' => $users, 'messages' => $messages] = self::generate_data();

        foreach ($users as $user) {
            $courses = [];
            foreach ($messages as $message) {
                $hassenderdata = $message->sender()->id == $user->id &&
                    $message->deleted($user) != message::DELETED_CONTENT;
                // Any recipient row holds the user's id: messages deleted forever and other
                // users' drafts too.
                if ($hassenderdata || $message->has_recipient($user)) {
                    $courses[$message->course->id] = true;
                }
            }

            $expectedcontextids = [];
            foreach (array_keys($courses) as $courseid) {
                $expectedcontextids[] = \context_course::instance($courseid)->id;
            }
            if (label::get_by_user(($user))) {
                $expectedcontextids[] = \context_user::instance($user->id)->id;
            }

            $contextlist = provider::get_contexts_for_userid($user->id);

            self::assertEqualsCanonicalizing($expectedcontextids, $contextlist->get_contextids());

            // User with already deleted data.

            provider::delete_data_for_user(
                new approved_contextlist(\core_user::get_user($user->id), 'local_mail', $expectedcontextids)
            );

            $contextlist = provider::get_contexts_for_userid($user->id);

            self::assertEquals([], $contextlist->get_contextids());
        }
    }

    public function test_get_users_in_context(): void {
        ['users' => $users, 'messages' => $messages] = self::generate_data();

        foreach (get_courses() as $course) {
            $courseusers = [];
            foreach ($messages as $message) {
                if ($message->course->id != $course->id) {
                    continue;
                }
                $sender = $message->sender();
                if ($message->deleted($sender) != message::DELETED_CONTENT) {
                    $courseusers[$sender->id] = true;
                }
                foreach ($message->recipients() as $user) {
                    $courseusers[$user->id] = true;
                }
            }
            $context = \context_course::instance($course->id);
            $userlist = new userlist($context, 'local_mail');

            provider::get_users_in_context($userlist);

            self::assertEqualsCanonicalizing(array_keys($courseusers), $userlist->get_userids());

            // All data of users already deleted.

            provider::delete_data_for_users(
                new approved_userlist($context, 'local_mail', array_keys($courseusers))
            );
            $userlist = new userlist($context, 'local_mail');

            provider::get_users_in_context($userlist);

            self::assertEquals([], $userlist->get_userids());
        }

        // Other context levels.
        $userlist = new userlist(\context_system::instance(), 'local_mail');
        provider::get_users_in_context($userlist);
        self::assertEqualsCanonicalizing([], $userlist->get_userids());
    }

    public function test_export_user_data(): void {
        ['users' => $users, 'messages' => $messages] = self::generate_data();

        $contexts = [\context_system::instance()];
        foreach (get_courses() as $course) {
            if ($course->id != SITEID) {
                $context = \context_course::instance($course->id);
                $contexts[] = $context;
            }
        }

        foreach ($users as $user) {
            $contextlist = new approved_contextlist(
                \core_user::get_user($user->id),
                'local_mail',
                array_column($contexts, 'id')
            );
            provider::export_user_data($contextlist);

            // Labels.
            $writer = writer::with_context(\context_user::instance($user->id));
            foreach (label::get_by_user($user) as $label) {
                $subcontext = [strings::get('pluginname'), strings::get('labels'), $label->id];
                self::assertIsObject($writer->get_data($subcontext));
            }

            // Messages.
            foreach ($contexts as $context) {
                $writer = writer::with_context($context);
                foreach ($messages as $message) {
                    $subcontext = [strings::get('pluginname'), strings::get('messages'), $message->id];
                    $iscourse = $message->course->id == $context->instanceid;
                    $hassenderdata = $message->sender()->id == $user->id &&
                        $message->deleted($user) != message::DELETED_CONTENT;
                    $hasrecipientdata = !$message->draft && $message->has_recipient($user) &&
                        $message->deleted($user) != message::DELETED_FOREVER;
                    if ($iscourse && ($hassenderdata || $hasrecipientdata)) {
                        self::assertIsObject($writer->get_data($subcontext));
                        self::assertCount($message->attachments, $writer->get_files($subcontext));
                    } else {
                        self::assertEmpty($writer->get_data($subcontext));
                    }
                }
            }

            writer::reset();
        }
    }

    /**
     * The sender of a generated message never named its recipients, and Moodle may hide them from
     * the sender: the graders of a submission.
     */
    public function test_export_of_generated_mail_does_not_name_the_recipients_to_its_sender(): void {
        $generator = $this->getDataGenerator();
        $course = new course($generator->create_course());
        $context = $course->get_context();
        $student = new user($generator->create_user());
        $grader = new user($generator->create_user());
        foreach ([$student, $grader] as $user) {
            $generator->enrol_user($user->id, $course->id);
        }
        $create = function (string $subject, ?string $component) use ($course, $student, $grader): message {
            $data = message_data::new($course, $student);
            $data->to = [$grader];
            $data->subject = $subject;
            $data->component = $component;
            $message = message::create($data);
            $message->send(time());
            return $message;
        };
        // As message_localmail leaves it, and as it was before the sender's copy was removed.
        $withoutcopy = $create('Without copy', 'mod_assign');
        $withoutcopy->set_deleted($student, message::DELETED_FOREVER);
        $withcopy = $create('With copy', 'mod_assign');
        // Written by the student, who removed their copy too.
        $written = $create('Written', null);
        $written->set_deleted($student, message::DELETED_FOREVER);

        $export = function (user $user) use ($context): \core_privacy\local\request\content_writer {
            writer::reset();
            provider::export_user_data(
                new approved_contextlist(\core_user::get_user($user->id), 'local_mail', [$context->id])
            );
            return writer::with_context($context);
        };
        $subcontext = fn(message $message) => [strings::get('pluginname'), strings::get('messages'), $message->id];

        $writer = $export($student);
        foreach ([$withoutcopy, $withcopy] as $message) {
            $data = $writer->get_data($subcontext($message));
            self::assertEquals($message->subject, $data->subject);
            self::assertEquals($student->fullname(), $data->from);
            self::assertObjectNotHasProperty('to', $data, $message->subject);
            self::assertStringNotContainsString($grader->fullname(), json_encode($data), $message->subject);
        }
        // The controls: mail the student wrote, and the same notifications exported by their recipient.
        self::assertEquals([$grader->fullname()], $writer->get_data($subcontext($written))->to);
        $writer = $export($grader);
        self::assertEquals([$grader->fullname()], $writer->get_data($subcontext($withoutcopy))->to);
        self::assertEquals([$grader->fullname()], $writer->get_data($subcontext($withcopy))->to);
    }

    public function test_export_user_preferences(): void {
        $this->setAdminUser();

        $user = $this->getDataGenerator()->create_user();
        $writer = writer::with_context(\context_system::instance());

        // Defaults.

        provider::export_user_preferences($user->id);

        $this->assertFalse($writer->has_any_data());

        // Custom.

        set_user_preference('local_mail_mailsperpage', 20, $user);
        set_user_preference('local_mail_markasread', true, $user);

        provider::export_user_preferences($user->id);

        $this->assertTrue($writer->has_any_data());

        $preferences = (array) $writer->get_user_preferences('local_mail');

        $this->assertEquals((object) [
            'value' => 20,
            'description' => get_string('privacy:metadata:preference:local_mail_mailsperpage', 'local_mail'),
        ], $preferences['local_mail_mailsperpage']);

        $this->assertEquals((object) [
            'value' => get_string('yes'),
            'description' => get_string('privacy:metadata:preference:local_mail_markasread', 'local_mail'),
        ], $preferences['local_mail_markasread']);
    }

    public function test_delete_data_for_all_users_in_context(): void {
        ['users' => $users, 'messages' => $messages] = self::generate_data();

        $course = $messages[0]->course;
        $context = $course->get_context();

        $fs = get_file_storage();

        provider::delete_data_for_all_users_in_context($context);

        self::assert_record_count(0, 'messages', ['courseid' => $course->id]);
        self::assert_record_count(0, 'message_users', ['courseid' => $course->id]);
        self::assert_record_count(0, 'message_labels', ['courseid' => $course->id]);
        foreach ($messages as $message) {
            if ($message->course->id == $course->id) {
                self::assert_record_count(0, 'message_refs', ['messageid' => $message->id]);
                self::assert_record_count(0, 'message_refs', ['reference' => $message->id]);
            } else {
                self::assert_message($message);
            }
        }
        self::assertEmpty($fs->get_area_files($context->id, 'local_mail', 'message'));
    }

    public function test_delete_data_for_user(): void {
        ['users' => $users, 'messages' => $messages] = self::generate_data();

        // Course context.

        $user = $messages[0]->sender();
        $course = $messages[0]->course;
        $contextlist = new approved_contextlist(
            \core_user::get_user($user->id),
            'local_mail',
            [$course->get_context()->id]
        );

        provider::delete_data_for_user($contextlist);

        self::assert_deleted_messages($messages, $user, $course);

        // User context.

        $contextlist = new approved_contextlist(
            \core_user::get_user($user->id),
            'local_mail',
            [\context_user::instance($user->id)->id]
        );

        provider::delete_data_for_user($contextlist);

        self::assertEquals([], label::get_by_user($user));
    }

    public function test_delete_data_for_users(): void {
        ['users' => $users, 'messages' => $messages] = self::generate_data();

        $course = $messages[0]->course;
        $context = $course->get_context();
        $user = $messages[0]->sender();
        $userlist = new approved_userlist($context, 'local_mail', [$user->id]);

        provider::delete_data_for_users($userlist);

        self::assert_deleted_messages($messages, $user, $course);
    }

    public function test_export_label_color(): void {
        $user = user::get((int) $this->getDataGenerator()->create_user()->id);
        $red = label::create($user, 'Red label', 'red');
        $plain = label::create($user, 'Plain label');

        provider::export_user_data(new approved_contextlist(
            \core_user::get_user($user->id),
            'local_mail',
            [\context_user::instance($user->id)->id]
        ));

        $writer = writer::with_context(\context_user::instance($user->id));
        $subcontext = [strings::get('pluginname'), strings::get('labels')];
        self::assertEquals(
            (object) ['name' => 'Red label', 'color' => get_string('colorred', 'local_mail')],
            $writer->get_data(array_merge($subcontext, [$red->id]))
        );
        // A label without colour exports no colour name.
        self::assertEquals(
            (object) ['name' => 'Plain label', 'color' => ''],
            $writer->get_data(array_merge($subcontext, [$plain->id]))
        );
    }

    public function test_delete_data_for_user_removes_the_recipient(): void {
        global $DB;

        $generator = $this->getDataGenerator();
        $course = new course($generator->create_course());
        $context = $course->get_context();
        $sender = new user($generator->create_user());
        $recipient = new user($generator->create_user());
        $other = new user($generator->create_user());
        $onlydraft = new user($generator->create_user());
        foreach ([$sender, $recipient, $other, $onlydraft] as $user) {
            $generator->enrol_user($user->id, $course->id);
        }
        $label = label::create($recipient, 'Kept');

        // Received and labelled, received and deleted forever, and on another user's draft.
        $data = message_data::new($course, $sender);
        $data->to = [$recipient, $other];
        $data->subject = 'Received';
        $received = message::create($data);
        $received->send(time());
        $received->set_labels($recipient, [$label]);
        $data = message_data::new($course, $sender);
        $data->to = [$recipient];
        $data->subject = 'Deleted forever';
        $forgotten = message::create($data);
        $forgotten->send(time());
        $forgotten->set_deleted($recipient, message::DELETED_FOREVER);
        $data = message_data::new($course, $sender);
        $data->to = [$recipient, $onlydraft];
        $data->subject = 'Draft';
        $draft = message::create($data);

        // A user whose only row is on another user's draft is reported, as that row holds their id.
        self::assertEquals([$context->id], provider::get_contexts_for_userid($onlydraft->id)->get_contextids());
        $userlist = new userlist($context, 'local_mail');
        provider::get_users_in_context($userlist);
        self::assertContains($onlydraft->id, array_map('intval', $userlist->get_userids()));

        provider::delete_data_for_user(new approved_contextlist(
            \core_user::get_user($recipient->id),
            'local_mail',
            [$context->id]
        ));

        self::assertEquals(0, $DB->count_records('local_mail_message_users', ['userid' => $recipient->id]));
        self::assertEquals(0, $DB->count_records('local_mail_message_labels', ['labelid' => $label->id]));
        // Only the user context of the label is left: no course row reports the course.
        self::assertEquals(
            [\context_user::instance($recipient->id)->id],
            provider::get_contexts_for_userid($recipient->id)->get_contextids()
        );
        // The control: the messages, and the rows of everybody else, stay.
        foreach ([$received, $forgotten, $draft] as $message) {
            self::assert_record_count(1, 'messages', ['id' => $message->id]);
            self::assert_record_count(1, 'message_users', ['messageid' => $message->id, 'userid' => $sender->id]);
        }
        self::assert_record_count(1, 'message_users', ['messageid' => $received->id, 'userid' => $other->id]);
        self::assert_record_count(1, 'message_users', ['messageid' => $draft->id, 'userid' => $onlydraft->id]);
        self::assertEquals('Received', message::get($received->id)->subject);
        self::assertEquals([$label->id => $label], label::get_by_user($recipient));
    }

    public function test_notification_preference_is_cores(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        external::set_preferences(['notifications' => ['email']]);

        // The preference the plugin writes for its message provider is exported by core_message.
        \core_message\privacy\provider::export_user_preferences($user->id);
        $preferences = (array) writer::with_context(\context_system::instance())->get_user_preferences('core_message');

        self::assertEquals('email', $preferences['message_provider_local_mail_mail_enabled']->value);
    }

    /**
     * Asserts that message for a user in a course has been deleted.
     *
     * @param array $messages Array of all messages.
     * @param user $user User.
     * @param course $course Course.
     * @return void
     */
    private static function assert_deleted_messages(array $messages, user $user, course $course): void {
        $userlabels = label::get_by_user($user);
        foreach ($messages as $message) {
            $sender = $message->sender();
            if ($message->course->id != $course->id) {
                self::assert_message($message);
            } else if ($message->draft && $user->id == $sender->id) {
                self::assert_record_count(0, 'messages', ['id' => $message->id]);
                self::assert_record_count(0, 'message_refs', ['messageid' => $message->id]);
                self::assert_record_count(0, 'message_users', ['messageid' => $message->id]);
                self::assert_record_count(0, 'message_labels', ['messageid' => $message->id]);
                self::assert_attachments([], $message);
            } else if ($message->has_recipient($user)) {
                // Received, deleted forever or another user's draft: no row keeps the user's id.
                self::assert_record_count(0, 'message_users', ['messageid' => $message->id, 'userid' => $user->id]);
                foreach ($userlabels as $label) {
                    self::assert_record_count(0, 'message_labels', [
                        'messageid' => $message->id,
                        'labelid' => $label->id,
                    ]);
                }
                // The message stays for its other participants.
                self::assert_record_count(1, 'messages', ['id' => $message->id]);
            } else if ($user->id == $sender->id) {
                self::assert_record_data('message_users', [
                    'messageid' => $message->id,
                    'userid' => $user->id,
                ], [
                    'unread' => 0,
                    'starred' => 0,
                    'deleted' => message::DELETED_CONTENT,
                ]);
                foreach ($userlabels as $label) {
                    self::assert_record_count(0, 'message_labels', [
                        'messageid' => $message->id,
                        'labelid' => $label->id,
                    ]);
                }
                self::assert_record_data('messages', [
                    'id' => $message->id,
                ], [
                    'subject' => '',
                    'content' => '',
                    'format' => FORMAT_PLAIN,
                    'attachments' => 0,
                    'normalizedsubject' => '',
                    'normalizedcontent' => '',
                ]);
                self::assert_attachments([], $message);
            } else {
                self::assert_message($message);
            }
        }
    }
}
