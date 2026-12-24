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
 * SPDX-FileCopyrightText: 2025-2026 Albert Gasset <albertgasset@fsfe.org>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail;

/**
 * Unit tests for message searches, covering result fetching and counts per course and label.
 *
 * @package    local_mail
 * @copyright  2023-2025 Proyecto UNIMOODLE, Albert Gasset
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers \local_mail\message_search
 */
final class message_search_test extends test\testcase {
    public function test_count(): void {
        $data = self::generate_data();

        foreach (self::messages_search_cases($data) as $search) {
            $expected = count(self::search_result($data['messages'], $search));
            self::assertEquals($expected, $search->count(), $search);
        }
    }

    public function test_count_per_course(): void {
        $data = self::generate_data();

        foreach (self::messages_search_cases($data) as $search) {
            $expected = [];
            foreach (self::search_result($data['messages'], $search) as $message) {
                $expected[$message->course->id] = ($expected[$message->course->id] ?? 0) + 1;
            }
            self::assertEquals($expected, $search->count_per_course(), $search);
        }
    }

    public function test_count_per_label(): void {
        $data = self::generate_data();

        foreach (self::messages_search_cases($data) as $search) {
            $expected = [];
            foreach (self::search_result($data['messages'], $search) as $message) {
                foreach ($message->get_labels($search->user) as $label) {
                    if (!$search->label || $search->label->id == $label->id) {
                        $expected[$label->id][$message->course->id] =
                            ($expected[$label->id][$message->course->id] ?? 0) + 1;
                    }
                }
            }
            self::assertEquals($expected, $search->count_per_label(), $search);
        }
    }

    public function test_get(): void {
        $data = self::generate_data();

        foreach (self::messages_search_cases($data) as $search) {
            $expected = self::search_result($data['messages'], $search);
            $result = $search->get(0, 0);
            self::assert_array_of_objects($expected, $result, $search);

            // Offset and limit.
            $expected = array_slice($expected, 5, 20, true);
            $result = $search->get(5, 20);
            self::assert_array_of_objects($expected, $result, $search);
        }

        // Invalid startid.
        try {
            $search = new message_search($data['users'][0]);
            $search->startid = 123;
            $search->get();
            self::fail();
        } catch (exception $e) {
            self::assertEquals('errormessagenotfound', $e->errorcode);
            self::assertEquals(123, $e->a);
        }

        // Invalid stopid.
        try {
            $search = new message_search($data['users'][0]);
            $search->stopid = 123;
            $search->get();
            self::fail();
        } catch (exception $e) {
            self::assertEquals('errormessagenotfound', $e->errorcode);
            self::assertEquals(123, $e->a);
        }
    }

    /**
     * Returns the generated messages filtered by search parameters.
     *
     * @param message[] $messages Array of messages.
     * @param message_search $search Search parameters.
     * @return message[] Found messages, ordered from newer to older and indexed by ID.
     */
    protected static function search_result(array $messages, message_search $search): array {
        $courseids = $search->course ? [$search->course->id] : array_keys(course::get_by_user($search->user));

        $result = [];

        foreach (array_reverse($messages) as $message) {
            if (
                !in_array($message->course->id, $courseids) ||
                $search->user->id != $message->sender()->id && !$message->has_recipient($search->user) ||
                $search->user->id != $message->sender()->id && $message->draft ||
                $search->label && !$message->has_label($search->label) ||
                $search->draft !== null && $search->draft != $message->draft ||
                $search->category !== null && $search->category != $message->category() ||
                $search->roles && !in_array($message->role($search->user), $search->roles) ||
                $search->unread !== null && $message->unread($search->user) != $search->unread ||
                $search->starred !== null && $message->starred($search->user) != $search->starred ||
                !$search->deleted && $message->deleted($search->user) != message::NOT_DELETED ||
                $search->deleted && $message->deleted($search->user) != message::DELETED ||
                $search->withfilesonly && $message->attachments == 0 ||
                $search->maxtime && $message->time > $search->maxtime ||
                $search->startid && !$search->reverse && $message->id >= $search->startid ||
                $search->startid && $search->reverse && $message->id <= $search->startid ||
                $search->stopid && !$search->reverse && $message->id <= $search->stopid ||
                $search->stopid && $search->reverse && $message->id >= $search->stopid
            ) {
                continue;
            }
            if ($search->content != '') {
                $found = false;
                $pattern = message::normalize_text($search->content, FORMAT_PLAIN);
                self::assertNotSame('', $pattern, 'The expected result of a text without letters is not covered here');
                if (\core_text::strpos(message::normalize_text($message->subject, FORMAT_PLAIN), $pattern) !== false) {
                    $found = true;
                }
                if (\core_text::strpos(message::normalize_text($message->content, FORMAT_PLAIN), $pattern) !== false) {
                    $found = true;
                }
                foreach ([$message->sender(), ...self::searchable_recipients($message)] as $user) {
                    if (\core_text::strpos($user->fullname(), $search->content) !== false) {
                        $found = true;
                    }
                }
                if (!$found) {
                    continue;
                }
            }
            if ($search->sendername != '') {
                if (\core_text::strpos($message->sender()->fullname(), $search->sendername) === false) {
                    continue;
                }
            }
            if ($search->recipientname != '') {
                $found = false;
                foreach (self::searchable_recipients($message) as $user) {
                    if (\core_text::strpos($user->fullname(), $search->recipientname) !== false) {
                        $found = true;
                    }
                }
                if (!$found) {
                    continue;
                }
            }

            $result[$message->id] = $message;
        }

        if ($search->reverse) {
            $result = array_reverse($result, true);
        }

        return $result;
    }

    /**
     * Returns the recipients of a message whose name a search can find it by.
     *
     * @param message $message Message.
     * @return user[] All but Bcc, and for a draft only the ones its author can be told.
     */
    private static function searchable_recipients(message $message): array {
        $recipients = $message->recipients(message::ROLE_TO, message::ROLE_CC);
        if ($message->draft) {
            $ids = array_column($recipients, 'id');
            $nameable = user_search::nameable_recipients($message->sender(), $message->course, $ids);
            $recipients = array_filter($recipients, fn(user $user): bool => isset($nameable[$user->id]));
        }

        return $recipients;
    }

    public function test_names_with_punctuation(): void {
        $generator = self::getDataGenerator();
        $course = new course($generator->create_course());
        $names = [
            'user' => ['Plain', 'Reader'],
            'punctuated' => ['Ana-Maria', "Sant'Ana"],
            'plain' => ['Ana Maria', 'Santana'],
        ];
        $u = [];
        foreach ($names as $key => [$firstname, $lastname]) {
            $u[$key] = new user($generator->create_user(['firstname' => $firstname, 'lastname' => $lastname]));
            $generator->enrol_user($u[$key]->id, $course->id);
        }
        $ids = [];
        foreach (['punctuated', 'plain'] as $key) {
            foreach (['received' => [$u[$key], $u['user']], 'sent' => [$u['user'], $u[$key]]] as $way => [$from, $to]) {
                $data = message_data::new($course, $from);
                $data->to = [$to];
                $data->subject = 'Well-known subject';
                $data->content = 'Text';
                $message = message::create($data);
                $message->send(time());
                $ids["$key $way"] = $message->id;
            }
        }
        $find = function (string $field, string $text) use ($u, $ids): array {
            $search = new message_search($u['user']);
            $search->$field = $text;
            $found = array_keys($search->get());
            self::assertCount($search->count(), $found);
            return array_keys(array_intersect($ids, $found));
        };

        self::assertEqualsCanonicalizing(['punctuated received'], $find('sendername', "Maria Sant'Ana"));
        // The name written without its hyphen is found too, as it was before.
        self::assertEqualsCanonicalizing(['punctuated received', 'plain received'], $find('sendername', 'Ana-Maria'));
        self::assertEqualsCanonicalizing(['punctuated sent'], $find('recipientname', "Sant'Ana"));
        self::assertEqualsCanonicalizing(['punctuated received', 'punctuated sent'], $find('content', "Sant'Ana"));
        self::assertEqualsCanonicalizing(['punctuated received', 'punctuated sent'], $find('content', '-'));

        // Text that matches nothing matches nothing, whatever it is made of.
        foreach (['content', 'sendername', 'recipientname'] as $field) {
            self::assertSame([], $find($field, '???'), $field);
            self::assertSame([], $find($field, '%'), $field);
        }

        // What already worked: stray punctuation and spaces around a name, and the normalized text.
        self::assertEqualsCanonicalizing(['plain received'], $find('sendername', ' Ana,  Maria '));
        self::assertEqualsCanonicalizing(['plain sent'], $find('recipientname', 'ana   maria santana'));
        self::assertCount(4, $find('content', 'well-known'));
        self::assertCount(4, $find('content', '  '));
    }

    public function test_content_search_looks_at_the_participants_of_each_message_only(): void {
        $user = new user(self::getDataGenerator()->create_user());
        $search = new message_search($user);
        $search->content = 'a';

        [, $wheresql] = (new \ReflectionMethod($search, 'get_base_sql'))->invoke($search);

        // A list of every matching message of the site would not name the row of the listing.
        self::assertStringContainsString('mu.messageid = i.messageid', $wheresql);
        self::assertStringNotContainsString('i.messageid IN (SELECT', $wheresql);
    }
}
