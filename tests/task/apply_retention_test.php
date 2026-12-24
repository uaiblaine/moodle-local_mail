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
 * SPDX-FileCopyrightText: 2026 Anderson Blaine
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail\task;

use local_mail\external;
use local_mail\local\retention;
use local_mail\course;
use local_mail\label;
use local_mail\message;
use local_mail\message_data;
use local_mail\user;

/**
 * Unit tests for the scheduled task that applies the retention policy.
 *
 * A row that changes between being selected and being acted on is reproduced by calling
 * apply() with a record read before the change. What no test covers is a change made while
 * apply() itself runs, which needs two processes.
 *
 * @package    local_mail
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_mail\task\apply_retention
 */
final class apply_retention_test extends \local_mail\test\testcase {
    /** @var course Course the fixture messages belong to. */
    private course $course;

    /** @var user Sender of the fixture messages. */
    private user $sender;

    /** @var user Recipient of the fixture messages. */
    private user $recipient;

    public function setUp(): void {
        parent::setUp();

        $this->resetAfterTest();

        $generator = self::getDataGenerator();
        $this->course = new course($generator->create_course());
        $this->sender = new user($generator->create_user());
        $this->recipient = new user($generator->create_user());
        $generator->enrol_user($this->sender->id, $this->course->id);
        $generator->enrol_user($this->recipient->id, $this->course->id);
    }

    /**
     * Sends a message dated far enough in the past to be past every threshold.
     *
     * @param ?string $component Component that generated it, or null if a person wrote it.
     * @return message Sent message.
     */
    private function send_old(?string $component): message {
        $time = time() - 400 * DAYSECS;
        $data = message_data::new($this->course, $this->sender);
        $data->to = [$this->recipient];
        $data->subject = 'Subject';
        $data->content = 'Content';
        $data->format = (int) FORMAT_PLAIN;
        $data->time = $time;
        $data->component = $component;
        $message = message::create($data);
        $message->send($time);

        return $message;
    }

    /**
     * Sends an old message carrying one attachment.
     *
     * @return message Sent message.
     */
    private function send_old_with_attachment(): message {
        $time = time() - 400 * DAYSECS;
        $data = message_data::new($this->course, $this->sender);
        $data->to = [$this->recipient];
        $data->subject = 'Subject';
        $data->content = 'Content';
        $data->format = (int) FORMAT_PLAIN;
        $data->time = $time;
        self::create_draft_file($data->draftitemid, 'file.txt', 'File');
        $message = message::create($data);
        $message->send($time);

        return $message;
    }

    /**
     * Puts a message in the trash and backdates the moment it got there.
     *
     * @param message $message Message to trash.
     * @param int $days How many days ago it should look like it was trashed.
     * @return void
     */
    private function trash_long_ago(message $message, int $days): void {
        global $DB;

        $message->set_deleted($this->recipient, message::DELETED);
        $DB->set_field(
            'local_mail_message_users',
            'timedeleted',
            time() - $days * DAYSECS,
            ['messageid' => $message->id, 'userid' => $this->recipient->id]
        );
    }

    /**
     * Configures the policy and runs the task, discarding its output.
     *
     * @param array $config Settings to store, keyed by name without the plugin prefix.
     * @return void
     */
    private function run_task(array $config): void {
        set_config('retentionenabled', '1', 'local_mail');
        foreach ($config as $name => $value) {
            set_config($name, (string) $value, 'local_mail');
        }

        ob_start();
        (new apply_retention())->execute();
        ob_end_clean();
    }

    /**
     * Returns the deleted status of a message for the recipient, read fresh.
     *
     * @param message $message Message to read.
     * @return int One of the message DELETED_* constants.
     */
    private function deleted_status(message $message): int {
        return message::get($message->id)->deleted($this->recipient);
    }

    public function test_nothing_happens_while_the_policy_is_off(): void {
        $message = $this->send_old('mod_forum');

        set_config('retentionenabled', '0', 'local_mail');
        set_config('retentionupdatesdays', '30', 'local_mail');
        ob_start();
        (new apply_retention())->execute();
        ob_end_clean();

        self::assertEquals(message::NOT_DELETED, $this->deleted_status($message));

        // Control: the same fixture, with the policy on.
        $this->run_task(['retentionupdatesdays' => 30]);
        self::assertEquals(message::DELETED, $this->deleted_status($message));
    }

    public function test_old_updates_are_moved_to_the_trash(): void {
        $swept = $this->send_old('mod_forum');
        $starred = $this->send_old('mod_forum');
        $starred->set_starred($this->recipient, true);
        $human = $this->send_old(null);

        $this->run_task(['retentionupdatesdays' => 30, 'retentionupdatestrashdays' => 0]);

        self::assertEquals(message::DELETED, $this->deleted_status($swept));
        self::assertEquals(message::NOT_DELETED, $this->deleted_status($starred));
        self::assertEquals(message::NOT_DELETED, $this->deleted_status($human));
    }

    public function test_updates_left_in_the_trash_stop_being_visible(): void {
        $expired = $this->send_old('mod_forum');
        $this->trash_long_ago($expired, 120);

        $recent = $this->send_old('mod_forum');
        $this->trash_long_ago($recent, 10);

        $this->run_task(['retentionupdatesdays' => 0, 'retentionupdatestrashdays' => 90]);

        self::assertEquals(message::DELETED_FOREVER, $this->deleted_status($expired));
        self::assertEquals(message::DELETED, $this->deleted_status($recent));
    }

    public function test_other_trashed_mail_follows_its_own_threshold(): void {
        $expired = $this->send_old(null);
        $this->trash_long_ago($expired, 60);

        $updates = $this->send_old('mod_forum');
        $this->trash_long_ago($updates, 60);

        // Only the clock for other mail is set, so the generated one has to stay put.
        $this->run_task(['retentionupdatesdays' => 0, 'retentionupdatestrashdays' => 0, 'retentiontrashdays' => 30]);

        self::assertEquals(message::DELETED_FOREVER, $this->deleted_status($expired));
        self::assertEquals(message::DELETED, $this->deleted_status($updates));
    }

    public function test_expiring_a_message_takes_its_label_rows_with_it(): void {
        global $DB;

        $message = $this->send_old(null);
        $label = label::create($this->recipient, 'Filed');
        $message->set_labels($this->recipient, [$label]);
        $this->trash_long_ago($message, 60);

        $conditions = ['messageid' => $message->id, 'labelid' => $label->id];
        self::assertTrue($DB->record_exists('local_mail_message_labels', $conditions));

        $this->run_task(['retentionupdatesdays' => 0, 'retentionupdatestrashdays' => 0, 'retentiontrashdays' => 30]);

        /*
         * The point of this assertion is not the label. It is that the sweep went
         * through set_deleted(), which is the only thing that keeps this table in step
         * with local_mail_message_users. A bulk update would leave the row here, and a
         * listing filtered by label reads this table rather than the other one, so the
         * message would still be sitting under its label with nothing to notice it.
         */
        self::assertEquals(message::DELETED_FOREVER, $this->deleted_status($message));
        self::assertFalse($DB->record_exists('local_mail_message_labels', $conditions));
    }

    public function test_a_message_nobody_holds_is_deleted_with_its_files(): void {
        global $DB;

        $fs = get_file_storage();
        $contextid = $this->course->get_context()->id;

        $gone = $this->send_old_with_attachment();
        $kept = $this->send_old_with_attachment();

        foreach ([$this->sender, $this->recipient] as $user) {
            $gone->set_deleted($user, message::DELETED_FOREVER);
        }

        // The control keeps one participant who never let go of it.
        $kept->set_deleted($this->recipient, message::DELETED_FOREVER);

        $this->run_task(['retentionpurge' => 1]);

        self::assertFalse($DB->record_exists('local_mail_messages', ['id' => $gone->id]));
        self::assertFalse($DB->record_exists('local_mail_message_users', ['messageid' => $gone->id]));
        self::assertEmpty($fs->get_area_files($contextid, 'local_mail', 'message', $gone->id, '', false));

        self::assertTrue($DB->record_exists('local_mail_messages', ['id' => $kept->id]));
        self::assertNotEmpty($fs->get_area_files($contextid, 'local_mail', 'message', $kept->id, '', false));
    }

    public function test_a_message_something_still_answers_is_kept(): void {
        global $DB;

        $answered = $this->send_old('mod_forum');
        $data = message_data::reply($answered, $this->recipient, false);
        $data->subject = 'Re: Subject';
        $data->content = 'Reply';
        $data->format = (int) FORMAT_PLAIN;
        $data->time = time() - 400 * DAYSECS;
        $reply = message::create($data);
        $reply->send($data->time);

        foreach ([$this->sender, $this->recipient] as $user) {
            $answered->set_deleted($user, message::DELETED_FOREVER);
        }

        $this->run_task(['retentionpurge' => 1]);

        /*
         * Nobody can see it any more, but the reply still points at it. Deleting it now
         * would leave that thread reading as a non sequitur, and any draft pinned to its
         * course by the same reference would come unpinned.
         */
        self::assertTrue($DB->record_exists('local_mail_messages', ['id' => $answered->id]));

        // Control: once the reply is gone too, the message goes.
        foreach ([$this->sender, $this->recipient] as $user) {
            $reply->set_deleted($user, message::DELETED_FOREVER);
        }
        $this->run_task(['retentionpurge' => 1]);

        self::assertFalse($DB->record_exists('local_mail_messages', ['id' => $answered->id]));
        self::assertFalse($DB->record_exists('local_mail_messages', ['id' => $reply->id]));
        self::assertFalse($DB->record_exists('local_mail_message_refs', ['reference' => $answered->id]));
    }

    public function test_nothing_is_deleted_while_the_purge_is_off(): void {
        global $DB;

        $message = $this->send_old('mod_forum');
        foreach ([$this->sender, $this->recipient] as $user) {
            $message->set_deleted($user, message::DELETED_FOREVER);
        }

        $this->run_task(['retentionpurge' => 0]);
        self::assertTrue($DB->record_exists('local_mail_messages', ['id' => $message->id]));

        // Control: the same fixture, with the purge on.
        $this->run_task(['retentionpurge' => 1]);
        self::assertFalse($DB->record_exists('local_mail_messages', ['id' => $message->id]));
    }

    public function test_a_run_reports_what_it_did(): void {
        $message = $this->send_old('mod_forum');

        set_config('retentionenabled', '1', 'local_mail');
        set_config('retentionupdatesdays', '30', 'local_mail');

        $sink = $this->redirectEvents();
        ob_start();
        (new apply_retention())->execute();
        ob_end_clean();
        $events = $sink->get_events();
        $sink->close();

        self::assertCount(1, $events);
        self::assertInstanceOf(\local_mail\event\retention_applied::class, $events[0]);

        /*
         * Attributed to nobody on purpose. Every other event in this plugin reads the
         * current user, which under cron is whoever the task runs as.
         */
        self::assertEquals(0, $events[0]->userid);

        /*
         * Two rows for one message: the recipient's copy and the sender's. The sender of
         * a notification is the person the activity named, not a robot account, so one
         * forum post to a large course leaves that teacher a copy per student in their
         * sent mail. Sweeping those is most of the point, and it is also what eventually
         * lets a message be removed at all, since that needs every participant to have
         * let go of it.
         */
        self::assertEquals(2, $events[0]->other['counts'][retention::STAGE_TRASH_UPDATES]);
        self::assertEquals(message::DELETED, $this->deleted_status($message));
        self::assertEquals(message::DELETED, message::get($message->id)->deleted($this->sender));
    }

    /**
     * Runs one stage of the task over a selection and returns how many rows it acted on.
     *
     * @param apply_retention $task Task.
     * @param retention $retention Selection.
     * @param string $stage One of the retention STAGE_* constants.
     * @return array Array with the number of rows and what the task logged.
     */
    private function run_stage(apply_retention $task, retention $retention, string $stage): array {
        $name = $stage == retention::STAGE_PURGE ? 'run_purge' : 'run_stage';
        $args = $stage == retention::STAGE_PURGE ? [$retention] : [$retention, $stage];

        ob_start();
        $done = (new \ReflectionMethod(apply_retention::class, $name))->invoke($task, ...$args);

        return [$done, ob_get_clean()];
    }

    /**
     * Returns a task that reads one row at a time and has no time for a second batch.
     *
     * @return apply_retention
     */
    private function hurried_task(): apply_retention {
        return new class extends apply_retention {
            /** Rows fetched per query. */
            const BATCH = 1;

            /** Seconds a stage may start new batches for. */
            const STAGE_SECONDS = 0;
        };
    }

    public function test_a_stage_out_of_time_says_that_rows_are_left(): void {
        $this->send_old('mod_forum');
        $this->send_old('mod_forum');
        set_config('retentionenabled', '1', 'local_mail');
        set_config('retentionupdatesdays', '30', 'local_mail');
        $retention = new retention();
        $stage = retention::STAGE_TRASH_UPDATES;
        self::assertSame(4, $retention->count($stage));

        for ($left = 3; $left >= 0; $left--) {
            [$done, $log] = $this->run_stage($this->hurried_task(), $retention, $stage);

            self::assertSame(1, $done);
            self::assertSame($left, $retention->count($stage));
            // The last run leaves nothing behind and does not say so.
            self::assertSame($left > 0, str_contains($log, 'work left'), $log);
        }
    }

    public function test_the_purge_out_of_time_says_that_messages_are_left(): void {
        foreach ([$this->send_old(null), $this->send_old(null)] as $message) {
            $message->set_deleted($this->sender, message::DELETED_FOREVER);
            $message->set_deleted($this->recipient, message::DELETED_FOREVER);
        }
        set_config('retentionenabled', '1', 'local_mail');
        set_config('retentionpurge', '1', 'local_mail');
        $retention = new retention();

        foreach ([1, 0] as $left) {
            [$done, $log] = $this->run_stage($this->hurried_task(), $retention, retention::STAGE_PURGE);

            self::assertSame(1, $done);
            self::assertSame($left, $retention->count(retention::STAGE_PURGE));
            self::assertSame($left > 0, str_contains($log, 'work left'), $log);
        }
    }

    public function test_the_purge_walks_past_held_messages_once(): void {
        global $DB;

        $held = $this->send_old(null);
        // A thread nobody holds, whose first message is freed only when the replies are gone.
        $thread = [$this->send_old(null)];
        foreach ([$this->recipient, $this->sender] as $user) {
            $data = message_data::reply(end($thread), $user, false);
            $data->subject = 'Re';
            $data->time = time() - 400 * DAYSECS;
            $reply = message::create($data);
            $reply->send($data->time);
            $thread[] = $reply;
        }
        $last = $this->send_old(null);
        foreach ([...$thread, $last] as $message) {
            $message->set_deleted($this->sender, message::DELETED_FOREVER);
            $message->set_deleted($this->recipient, message::DELETED_FOREVER);
        }
        set_config('retentionenabled', '1', 'local_mail');
        set_config('retentionpurge', '1', 'local_mail');
        $retention = new class extends retention {
            /** @var int[] Ids after which each batch of the walk was asked. */
            public array $cursors = [];

            #[\Override]
            public function purgeable(int $afterid = 0, int $limit = 100, ?array $among = null): array {
                if ($among === null) {
                    $this->cursors[] = $afterid;
                }
                return parent::purgeable($afterid, $limit, $among);
            }
        };
        $task = new class extends apply_retention {
            /** Rows fetched per query. */
            const BATCH = 1;
        };

        [$done] = $this->run_stage($task, $retention, retention::STAGE_PURGE);

        // Everything went in one run, the thread included, and only what was held stays.
        self::assertSame(4, $done);
        self::assertEquals([$held->id], array_keys($DB->get_records('local_mail_messages')));
        // No batch went back to the start, where the held messages would be tested again.
        self::assertSame([0, end($thread)->id, $last->id], $retention->cursors);
    }

    public function test_an_update_taken_out_of_the_trash_stays_out(): void {
        $restored = $this->send_old('mod_forum');
        $untouched = $this->send_old('mod_forum');
        $restored->set_deleted($this->recipient, message::DELETED);
        self::setUser($this->recipient->id);

        external::set_deleted($restored->id, message::NOT_DELETED);
        self::setAdminUser();
        $this->run_task(['retentionupdatesdays' => 30, 'retentionupdatestrashdays' => 0]);

        self::assertEquals(message::NOT_DELETED, $this->deleted_status($restored));
        self::assertEquals(message::DELETED, $this->deleted_status($untouched));

        // Put in the trash again by its owner, it expires from there like any other.
        $restored = message::get($restored->id);
        $this->trash_long_ago($restored, 120);
        $this->run_task(['retentionupdatesdays' => 0, 'retentionupdatestrashdays' => 90]);
        self::assertEquals(message::DELETED_FOREVER, $this->deleted_status($restored));
    }

    public function test_a_message_saved_after_the_batch_was_read_is_kept(): void {
        $label = label::create($this->recipient, 'Keep');
        $reply = function (message $message): void {
            message::create(message_data::reply($message, $this->recipient, false));
        };
        $saves = [
            'starred' => fn(message $message) => $message->set_starred($this->recipient, true),
            'labelled' => fn(message $message) => $message->set_labels($this->recipient, [$label]),
            'answered' => $reply,
            'restored' => fn(message $message) => $message->set_deleted($this->recipient, message::NOT_DELETED),
            // The control.
            'untouched' => fn(message $message) => null,
        ];
        set_config('retentionenabled', '1', 'local_mail');
        set_config('retentionupdatestrashdays', '90', 'local_mail');
        set_config('retentiontrashdays', '90', 'local_mail');

        $apply = new \ReflectionMethod(apply_retention::class, 'apply');
        foreach ($saves as $name => $save) {
            $message = $this->send_old('mod_forum');
            $this->trash_long_ago($message, 120);
            $retention = new retention();
            $records = array_filter(
                $retention->batch(retention::STAGE_EXPIRE_UPDATES),
                fn($record) => $record->messageid == $message->id,
            );
            self::assertCount(1, $records, $name);

            $save($message);
            $done = $apply->invoke(new apply_retention(), $retention, retention::STAGE_EXPIRE_UPDATES, reset($records));

            self::assertSame($name == 'untouched', $done, $name);
            self::assertSame($name == 'untouched', $this->deleted_status($message) == message::DELETED_FOREVER, $name);
        }

        // Other mail in the trash expires even with a star: its owner put it there.
        $message = $this->send_old(null);
        $this->trash_long_ago($message, 120);
        $records = $retention->batch(retention::STAGE_EXPIRE_TRASH);
        $message->set_starred($this->recipient, true);
        self::assertTrue($apply->invoke(new apply_retention(), $retention, retention::STAGE_EXPIRE_TRASH, reset($records)));
    }

    public function test_mail_of_a_deleted_sender_is_purged_once_its_recipient_lets_go(): void {
        global $DB;

        $gone = $this->send_old_with_attachment();
        $held = $this->send_old_with_attachment();
        delete_user($DB->get_record('user', ['id' => $this->sender->id]));
        $gone = message::get($gone->id);
        $gone->set_deleted($this->recipient, message::DELETED_FOREVER);

        $this->run_task(['retentionpurge' => 1]);

        self::assertFalse($DB->record_exists('local_mail_messages', ['id' => $gone->id]));
        self::assert_attachments([], $gone);
        // The control: the recipient still holds the other one.
        self::assertEquals('Subject', message::get($held->id)->subject);
        self::assert_attachments(['file.txt' => 'File'], $held);
    }
}
