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
 * SPDX-FileCopyrightText: 2025 Albert Gasset <albertgasset@fsfe.org>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail;

/**
 * Criteria for searching and counting the messages of a user.
 *
 * @package    local_mail
 * @copyright  2023-2025 Proyecto UNIMOODLE, Albert Gasset
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class message_search {
    /** @var user Search messages sent or received by this user. */
    public user $user;

    /** @var ?course If not null, search messages in this course. */
    public ?course $course = null;

    /** @var ?label If not null, search messages with this label. */
    public ?label $label = null;

    /** @var ?bool If not null, search messages with this draft status. */
    public ?bool $draft = null;

    /** @var ?int If not null, search messages of this category, one of the message CATEGORY_* constants. */
    public ?int $category = null;

    /** @var int[] If not empty, search messages in which the user has one of these roles. */
    public array $roles = [];

    /** @var ?bool If not null, search messages with this unread status. */
    public ?bool $unread = null;

    /** @var ?bool If not null, search messages with this starred status. */
    public ?bool $starred = null;

    /** @var bool If true, search deleted messages. */
    public bool $deleted = false;

    /** @var string If not empty, search messages with this text in the subject, content, sender or receivers. */
    public string $content = '';

    /** @var string If not empty, search messages with this sender. */
    public string $sendername = '';

    /** @var string If not empty, search messages with this recipient. */
    public string $recipientname = '';

    /** @var bool If true, search nessages with attachments. */
    public bool $withfilesonly = false;

    /** @var int If not zero, search messages older than this date. */
    public int $maxtime = 0;

    /** @var ?int If not null, start serching from the position of this message (excluded). */
    public ?int $startid = null;

    /** @var ?int If not null, stop serching at the position of this message (excluded). */
    public ?int $stopid = null;

    /** @var bool Search messages from older to newer instead of from newer to older. */
    public bool $reverse = false;

    /**
     * Constructs the criteria for searching messages.
     *
     * @param user $user Search messages sent or received by this user.
     */
    public function __construct(user $user) {
        $this->user = $user;
    }

    /**
     * Convert search parameters to a string.
     *
     * Used for debugging.
     */
    public function __toString(): string {
        $params = [];
        $params['user'] = $this->user->id;
        if ($this->course) {
            $params['course'] = $this->course->id;
        }
        if ($this->label) {
            $params['label'] = $this->label->id;
        }
        if ($this->draft !== null) {
            $params['draft'] = $this->draft;
        }
        if ($this->category !== null) {
            $params['category'] = $this->category;
        }
        if ($this->roles) {
            $params['roles'] = $this->roles;
        }
        if ($this->unread !== null) {
            $params['unread'] = $this->unread;
        }
        if ($this->starred !== null) {
            $params['starred'] = $this->starred;
        }
        if ($this->deleted) {
            $params['deleted'] = true;
        }
        if ($this->content != '') {
            $params['content'] = $this->content;
        }
        if ($this->sendername != '') {
            $params['sendername'] = $this->sendername;
        }
        if ($this->recipientname != '') {
            $params['recipientname'] = $this->recipientname;
        }
        if ($this->withfilesonly) {
            $params['withfilesonly'] = true;
        }
        if ($this->maxtime) {
            $params['maxtime'] = $this->maxtime;
        }
        if ($this->startid) {
            $params['startid'] = $this->startid;
        }
        if ($this->stopid) {
            $params['stop'] = $this->stopid;
        }
        if ($this->reverse) {
            $params['reverse'] = true;
        }
        $str = '';
        foreach ($params as $name => $value) {
            $str .= $str ? "\n$name: " : "$name: ";
            if (is_array($value)) {
                $str .= implode(', ', $value);
            } else if (is_bool($value)) {
                $str .= $value ? 'true' : 'false';
            } else {
                $str .= $value;
            }
        }
        return $str;
    }

    /**
     * Counts the number of messages that match the search parameters.
     *
     * @return int
     */
    public function count(): int {
        global $DB;

        [$fromsql, $wheresql, $ordersql, $params] = $this->get_base_sql();

        $sql = "SELECT COUNT(*) $fromsql $wheresql";

        return $DB->count_records_sql($sql, $params);
    }

    /**
     * Counts the number of messages per course that match the search parameters.
     *
     * @return int[] Array of number of messages, indexed by course ID.
     */
    public function count_per_course(): array {
        global $DB;

        [$fromsql, $wheresql, $ordersql, $params] = $this->get_base_sql();

        $sql = "SELECT i.courseid, COUNT(*) AS num $fromsql $wheresql GROUP BY i.courseid ORDER BY i.courseid";

        $result = [];
        foreach ($DB->get_records_sql($sql, $params) as $record) {
            $result[$record->courseid] = (int) $record->num;
        }

        return $result;
    }

    /**
     * Counts the number of messages per label that match the search parameters.
     *
     * @return int[][] Array of number of messages, indexed by label ID and course ID.
     */
    public function count_per_label(): array {
        global $DB;

        [$fromsql, $wheresql, $ordersql, $params] = $this->get_base_sql(true);

        $sql = "SELECT MIN(i.id), i.labelid, i.courseid, COUNT(*) AS num $fromsql $wheresql"
            . " GROUP BY i.labelid, i.courseid ORDER BY i.labelid, i.courseid";

        $result = [];
        foreach ($DB->get_records_sql($sql, $params) as $record) {
            $result[$record->labelid][$record->courseid] = (int) $record->num;
        }

        return $result;
    }

    /**
     * Gets messages that match the search parameters.
     *
     * @param int $offset Skip this number of messages.
     * @param int $limit Maximum number of messages, 0 means no limit.
     * @return message[] Found messages, ordered from newer to older (unless reversed), and indexed by ID.
     */
    public function get(int $offset = 0, int $limit = 0): array {
        global $DB;

        [$fromsql, $wheresql, $ordersql, $params] = $this->get_base_sql();

        $sql = "SELECT i.messageid $fromsql $wheresql $ordersql";

        $records = $DB->get_records_sql($sql, $params, $offset, $limit);

        $result = message::get_many(array_keys($records));

        return $this->reverse ? array_reverse($result, true) : $result;
    }

    /**
     * Returns the base SQL and parameters of the search.
     *
     * @param bool $countperlabel Return SQL for counting per label.
     *
     * @return array Array with: FROM fragment, WHERE fragment, ORDER fragment and array of parameters.
     */
    private function get_base_sql(bool $countperlabel = false) {
        global $DB;

        assert(!$this->label || $this->label->userid == $this->user->id);

        $selects = [];
        $params = [];

        $conditions = [
            'courseid' => $this->course->id ?? array_keys(course::get_by_user(($this->user))),
            'draft' => $this->draft ?? [0, 1],
            'role' => $this->roles ?: [message::ROLE_FROM, message::ROLE_TO, message::ROLE_CC, message::ROLE_BCC],
            'unread' => $this->unread ?? [0, 1],
            'starred' => $this->starred ?? [0, 1],
            'deleted' => $this->deleted ? message::DELETED : message::NOT_DELETED,
        ];

        if ($this->label || $countperlabel) {
            $fromsql = 'FROM {local_mail_message_labels} i';
            $conditions['labelid'] = $this->label->id ?? array_keys(label::get_by_user($this->user));
        } else {
            $fromsql = 'FROM {local_mail_message_users} i';
            $conditions['userid'] = $this->user->id;
            if ($this->category !== null) {
                $conditions['category'] = $this->category;
            }
        }

        /*
         * Only the per-user rows carry the denormalized category, because only they are
         * ever filtered by it: label and trash listings are category-agnostic. A caller
         * that combines a category with a label therefore has to reach the message
         * itself, which is what widens the join below.
         */
        $categoryviajoin = $this->category !== null && ($this->label || $countperlabel);

        foreach ($conditions as $field => $items) {
            if (is_array($items) && empty($items)) {
                // No courses or labels, return an empty result.
                $selects[] = '1 = 0';
            } else {
                [$condsql, $condparams] = $DB->get_in_or_equal($items, SQL_PARAMS_NAMED, $field);
                $selects[] = 'i.' . $field . ' ' . $condsql;
                $params = array_merge($params, $condparams);
            }
        }

        $selects[] = '(i.draft = 0 OR i.role = :rolefrom)';
        $params['rolefrom'] = message::ROLE_FROM;

        $content = self::clean_text($this->content);
        $sendername = self::clean_text($this->sendername);
        $recipientname = self::clean_text($this->recipientname);

        if ($content != '' || $this->withfilesonly || $categoryviajoin) {
            $fromsql .= ' JOIN {local_mail_messages} m ON m.id = i.messageid';
        }

        if ($categoryviajoin) {
            $selects[] = $this->category == message::CATEGORY_UPDATES ? 'm.component IS NOT NULL' : 'm.component IS NULL';
        }

        if ($content != '') {
            $contentselects = [];
            // The columns are normalized, so the text is too. Nothing is left of one made only of
            // punctuation, which can still match a name.
            $normalized = message::normalize_text($content, FORMAT_PLAIN);
            if ($normalized != '') {
                $contentselects[] = $DB->sql_like('m.normalizedsubject', ':contentsubject', false, false);
                $contentselects[] = $DB->sql_like('m.normalizedcontent', ':contentcontent', false, false);
                $params['contentsubject'] = '%' . $DB->sql_like_escape($normalized) . '%';
                $params['contentcontent'] = $params['contentsubject'];
            }
            /*
             * Tied to the row of the listing, so that it is answered from the participants of each
             * message of the user. A list of matching messages would be built for the whole site,
             * as the database cannot turn it into a join inside this OR.
             */
            $roles = [message::ROLE_FROM, message::ROLE_TO, message::ROLE_CC];
            [$usersql, $userparams] = $this->participants_sql('content', $roles, $content, $conditions['courseid']);
            $contentselects[] = "EXISTS (SELECT 1 $usersql AND mu.messageid = i.messageid)";
            $params = array_merge($params, $userparams);
            $selects[] = '((' . implode(') OR (', $contentselects) . '))';
        }

        if ($sendername != '') {
            $roles = [message::ROLE_FROM];
            [$usersql, $userparams] = $this->participants_sql('sendername', $roles, $sendername, $conditions['courseid']);
            $selects[] = "i.messageid IN (SELECT mu.messageid $usersql)";
            $params = array_merge($params, $userparams);
        }

        if ($recipientname != '') {
            $roles = [message::ROLE_TO, message::ROLE_CC];
            [$usersql, $userparams] = $this->participants_sql('recipientname', $roles, $recipientname, $conditions['courseid']);
            $selects[] = "i.messageid IN (SELECT mu.messageid $usersql)";
            $params = array_merge($params, $userparams);
        }

        if ($this->withfilesonly) {
            $selects[] = 'm.attachments > 0';
        }

        if ($this->maxtime) {
            $selects[] = 'i.time <= :filtertime';
            $params['filtertime'] = $this->maxtime;
        }

        if ($this->startid) {
            $starttime = $DB->get_field('local_mail_messages', 'time', ['id' => $this->startid]);
            if ($starttime === false) {
                throw new exception('errormessagenotfound', $this->startid);
            }
            if ($this->reverse) {
                $selects[] = 'i.time >= :starttime1 AND (i.time > :starttime2 OR i.messageid > :startid)';
            } else {
                $selects[] = 'i.time <= :starttime1 AND (i.time < :starttime2 OR i.messageid < :startid)';
            }
            $params['startid'] = $this->startid;
            $params['starttime1'] = $starttime;
            $params['starttime2'] = $starttime;
        }

        if ($this->stopid) {
            $stoptime = $DB->get_field('local_mail_messages', 'time', ['id' => $this->stopid]);
            if ($stoptime === false) {
                throw new exception('errormessagenotfound', $this->stopid);
            }
            if ($this->reverse) {
                $selects[] = 'i.time <= :stoptime1 AND (i.time < :stoptime2 OR i.messageid < :stopid)';
            } else {
                $selects[] = 'i.time >= :stoptime1 AND (i.time > :stoptime2 OR i.messageid > :stopid)';
            }
            $params['stopid'] = $this->stopid;
            $params['stoptime1'] = $stoptime;
            $params['stoptime2'] = $stoptime;
        }

        $wheresql = 'WHERE ' . implode(' AND ', $selects);

        if ($this->reverse) {
            $ordersql = 'ORDER BY i.time ASC, i.messageid ASC';
        } else {
            $ordersql = 'ORDER BY i.time DESC, i.messageid DESC';
        }

        return [$fromsql, $wheresql, $ordersql, $params];
    }

    /**
     * Returns a searched text without leading, trailing or repeated spaces.
     *
     * @param string $text Text typed by the user.
     * @return string
     */
    private static function clean_text(string $text): string {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Returns the SQL that finds the participants of messages whose name contains a text.
     *
     * Names are stored as they are written, so the text is compared as typed, hyphens and
     * apostrophes included. It is compared normalized too, which finds a name typed with stray
     * punctuation.
     *
     * @param string $prefix Prefix of the parameters.
     * @param int[] $roles Roles of the participants, message ROLE_* constants.
     * @param string $text Text to find, not empty.
     * @param int|int[] $courseids ID or IDs of the searched courses.
     * @param bool $drafts Whether to leave out the draft recipients withheld from the user.
     * @return array Array with the FROM and WHERE fragment, of aliases mu and u, and its parameters.
     */
    private function participants_sql(string $prefix, array $roles, string $text, $courseids, bool $drafts = true): array {
        global $CFG, $DB;

        $fullnamefield = $DB->sql_fullname('u.firstname', 'u.lastname');
        [$rolesql, $params] = $DB->get_in_or_equal($roles, SQL_PARAMS_NAMED, $prefix . 'role');
        $params[$prefix . 'guestid'] = $CFG->siteguest;

        $namesqls = [];
        foreach (array_unique([$text, message::normalize_text($text, FORMAT_PLAIN)]) as $i => $name) {
            if ($name != '') {
                $namesqls[] = $DB->sql_like($fullnamefield, ":{$prefix}fullname{$i}", false, false);
                $params["{$prefix}fullname{$i}"] = '%' . $DB->sql_like_escape($name) . '%';
            }
        }

        $sql = "FROM {local_mail_message_users} mu"
            . " JOIN {user} u ON u.id = mu.userid"
            . " WHERE u.id <> :{$prefix}guestid AND u.deleted = 0 AND u.confirmed = 1"
            . " AND mu.role $rolesql"
            . " AND (" . implode(' OR ', $namesqls) . ")";

        if ($drafts && $this->draft !== false && $roles != [message::ROLE_FROM]) {
            $withheldids = $this->withheld_recipients($text, $courseids);
            if ($withheldids) {
                [$withheldsql, $withheldparams] = $DB->get_in_or_equal($withheldids, SQL_PARAMS_NAMED, $prefix . 'id', false);
                $sql .= " AND mu.id $withheldsql";
                $params = array_merge($params, $withheldparams);
            }
        }

        return [$sql, $params];
    }

    /**
     * Returns the recipients of the user's drafts that have a matching name the user cannot be told.
     *
     * The responses withhold these names ({@see user_search::nameable_recipients()}), and a search
     * that found the draft by one of them would confirm it. Only the matching recipients are
     * checked: almost always none, so the usual cost is one query over the user's own drafts.
     *
     * @param string $text Text to find, not empty.
     * @param int|int[] $courseids ID or IDs of the searched courses.
     * @return int[] IDs of rows of local_mail_message_users.
     */
    private function withheld_recipients(string $text, $courseids): array {
        global $DB;

        if (!$courseids) {
            return [];
        }

        $roles = [message::ROLE_TO, message::ROLE_CC];
        [$usersql, $params] = $this->participants_sql('withheld', $roles, $text, $courseids, false);
        [$coursesql, $courseparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'withheldcourse');
        $sql = "SELECT mu.id, mu.courseid, mu.userid $usersql"
            . " AND mu.messageid IN (SELECT a.messageid FROM {local_mail_message_users} a"
            . " WHERE a.userid = :withheldauthor AND a.courseid $coursesql AND a.draft = 1 AND a.role = :withheldrolefrom)";
        $params = array_merge($params, $courseparams);
        $params['withheldauthor'] = $this->user->id;
        $params['withheldrolefrom'] = message::ROLE_FROM;

        $recipients = [];
        foreach ($DB->get_records_sql($sql, $params) as $record) {
            $recipients[$record->courseid][$record->id] = (int) $record->userid;
        }

        $result = [];
        foreach ($recipients as $courseid => $userids) {
            $nameable = user_search::nameable_recipients($this->user, course::get($courseid), array_unique($userids));
            $withheld = array_filter($userids, fn(int $userid): bool => !isset($nameable[$userid]));
            $result = array_merge($result, array_keys($withheld));
        }

        return $result;
    }
}
