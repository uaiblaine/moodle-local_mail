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
 * SPDX-FileCopyrightText: 2024-2025 Albert Gasset <albertgasset@fsfe.org>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail;

/**
 * A course in which messages can be exchanged.
 *
 * @package    local_mail
 * @copyright  2023-2025 Proyecto UNIMOODLE, Albert Gasset
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course {
    /** @var int Courses {@see self::exists_for_user()} looks at in its first query. */
    public const PROBE_SIZE = 10;

    /** @var int Course ID. */
    public int $id;

    /** @var int ID of the category the course is in. */
    public int $category;

    /** @var string Short name. */
    public string $shortname;

    /** @var string Full name. */
    public string $fullname;

    /** @var bool Visible. */
    public bool $visible;

    /** @var int Group mode. */
    public int $groupmode;

    /**
     * Constructs a course instance from a database record.
     *
     * @param \stdClass $record A database record from table course.
     */
    public function __construct(\stdClass $record) {
        $this->id = (int) $record->id;
        $this->category = (int) $record->category;
        $this->shortname = $record->shortname;
        $this->fullname = $record->fullname;
        $this->visible = $record->visible;
        $this->groupmode = (int) $record->groupmode;
    }

    /**
     * Cache of user courses.
     *
     * @return \cache
     */
    public static function cache(): \cache {
        return \cache::make('local_mail', 'courses');
    }

    /**
     * Gets a course from the database.
     *
     * @param int $id ID of the course to get.
     * @return self
     */
    public static function get(int $id): self {
        $courses = self::get_many([$id]);

        return $courses[$id];
    }

    /**
     * Gets courses in which the given user can read mail.
     *
     * A course is one when the user is enrolled with "local/mail:viewmail" or
     * "local/mail:usemail" and can see it: a hidden course counts only for a user with
     * "moodle/course:viewhiddencourses" there, the filter enrol_get_users_courses() applies, so
     * a student does not keep mailing in a course hidden from them. Every listing is scoped to
     * these courses; {@see self::get_writable_by_user()} is the subset the user can write in.
     *
     * @param user $user User.
     * @return self[] Array of courses indexed by ID.
     */
    public static function get_by_user(user $user): array {
        self::load_user($user);

        return self::get_many(self::cache()->get('courseids'));
    }

    /**
     * Whether the user can read mail in at least one course, that is {@see self::get_by_user()} is not empty.
     *
     * The navbar asks this on every page, so it builds no list and writes no cache: it reuses the
     * list when this request already loaded it for the user, and otherwise looks at the user's
     * courses in id order, at most PROBE_SIZE in a first query and the rest in a second one only
     * when none of those qualifies. A user who can read mail in an early course costs one bounded
     * query, whatever the number of enrolments.
     *
     * The query mirrors enrol_get_all_users_courses($userid, true) and the hidden-course filter of
     * enrol_get_users_courses(), the two {@see self::load_user()} relies on; keep them in step.
     *
     * @param user $user User.
     * @return bool
     */
    public static function exists_for_user(user $user): bool {
        global $DB;

        $cache = self::cache();
        if ($user->id == $cache->get('userid')) {
            return (bool) $cache->get('courseids');
        }

        // The guard of enrol_get_all_users_courses().
        if (empty($user->id) || isguestuser($user->id)) {
            return false;
        }

        $ctxselect = \context_helper::get_preload_record_columns_sql('ctx');
        $sql = "SELECT c.id, c.visible, $ctxselect
                  FROM {course} c
                  JOIN (SELECT DISTINCT e.courseid
                          FROM {enrol} e
                          JOIN {user_enrolments} ue ON ue.enrolid = e.id AND ue.userid = :userid
                         WHERE ue.status = :active AND e.status = :enabled
                               AND ue.timestart < :now1 AND (ue.timeend = 0 OR ue.timeend > :now2)
                       ) en ON en.courseid = c.id
             LEFT JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = :contextlevel
                 WHERE c.id <> :siteid
              ORDER BY c.id";
        $now = \core\di::get(\core\clock::class)->time();
        $params = [
            'userid' => $user->id,
            'active' => ENROL_USER_ACTIVE,
            'enabled' => ENROL_INSTANCE_ENABLED,
            'now1' => $now,
            'now2' => $now,
            'contextlevel' => CONTEXT_COURSE,
            'siteid' => SITEID,
        ];

        // The first page decides for almost every user; the second one covers the rest.
        foreach ([[0, self::PROBE_SIZE], [self::PROBE_SIZE, 0]] as [$limitfrom, $limitnum]) {
            $records = $DB->get_records_sql($sql, $params, $limitfrom, $limitnum);
            foreach ($records as $record) {
                \context_helper::preload_from_record($record);
                $context = \context_course::instance($record->id);
                if (!$record->visible && !has_capability('moodle/course:viewhiddencourses', $context, $user->id)) {
                    continue;
                }
                if (
                    has_capability('local/mail:usemail', $context, $user->id, false)
                    || has_capability('local/mail:viewmail', $context, $user->id, false)
                ) {
                    return true;
                }
            }
            if (count($records) < self::PROBE_SIZE) {
                break;
            }
        }

        return false;
    }

    /**
     * Gets courses in which the given user can write, reply, forward and send mail.
     *
     * Those of {@see self::get_by_user()} where the user holds "local/mail:usemail". A frozen
     * course is never one: context freezing denies every write capability, so its mail stays
     * readable through "local/mail:viewmail" alone.
     *
     * @param user $user User.
     * @return self[] Array of courses indexed by ID.
     */
    public static function get_writable_by_user(user $user): array {
        self::load_user($user);

        return self::get_many(self::cache()->get('writableids'));
    }

    /**
     * Fills the cache with the courses of a user, unless it already holds them.
     *
     * Usemail counts as read access as well, so a role that kept it and lost viewmail is not
     * left writing mail it cannot read.
     *
     * @param user $user User.
     */
    private static function load_user(user $user): void {
        $cache = self::cache();

        if ($user->id == $cache->get('userid')) {
            return;
        }

        $courses = [];
        $writableids = [];
        foreach (enrol_get_users_courses($user->id, true) as $record) {
            $context = \context_course::instance($record->id);
            $canwrite = has_capability('local/mail:usemail', $context, $user->id, false);
            if ($canwrite || has_capability('local/mail:viewmail', $context, $user->id, false)) {
                $courses[$record->id] = new self($record);
            }
            if ($canwrite) {
                $writableids[] = (int) $record->id;
            }
        }

        $cache->purge();
        $cache->set_many($courses);
        $cache->set('courseids', array_keys($courses));
        $cache->set('writableids', $writableids);
        $cache->set('userid', $user->id);
    }

    /**
     * Gets multiple courses from the database.
     *
     * @param int[] $ids IDs of the courses to get.
     * @return self[] Array of courses indexed by ID.
     */
    public static function get_many(array $ids): array {
        global $DB;

        $courses = self::cache()->get_many($ids);
        $missingids = array_filter($ids, fn($id) => !$courses[$id]);

        if ($missingids) {
            [$sqlid, $params] = $DB->get_in_or_equal($missingids, SQL_PARAMS_NAMED, 'courseid');
            $select = "id $sqlid AND id <> :siteid";
            $params['siteid'] = SITEID;
            $fields = 'id, category, shortname, fullname, visible, groupmode';
            $records = $DB->get_records_select('course', $select, $params, '', $fields);
            foreach ($missingids as $id) {
                if (isset($records[$id])) {
                    $courses[$id] = new self($records[$id]);
                } else {
                    throw new exception('errorcoursenotfound', $id);
                }
            }
        }

        return $courses;
    }

    /**
     * Gets the context of the course.
     *
     * @return \context_course
     */
    public function get_context(): \context_course {
        return \context_course::instance($this->id);
    }

    /**
     * Returns the course groups visible by the user.
     *
     * A group whose members only see their own membership is left out, unless the user can view
     * hidden groups: searching in it would list nobody, or tell who else belongs to it.
     *
     * @param user $user User.
     * @return string[] Array of group names, including "All groups", indexed by ID.
     */
    public function get_viewable_groups(user $user): array {
        if ($this->groupmode == NOGROUPS) {
            return [];
        }

        $result = [];

        $accessallgroups = has_capability('moodle/site:accessallgroups', $this->get_context(), $user->id);

        if ($this->groupmode == VISIBLEGROUPS || $accessallgroups) {
            $result[0] = get_string('allgroups', 'local_mail');
            $userid = 0;
        } else {
            $userid = $user->id;
        }

        $viewhidden = has_capability('moodle/course:viewhiddengroups', $this->get_context(), $user->id);
        $groups = groups_get_all_groups($this->id, $userid);

        foreach ($groups as $group) {
            if ($group->visibility == GROUPS_VISIBILITY_OWN && !$viewhidden) {
                continue;
            }
            $result[$group->id] = $group->name;
        }

        return $result;
    }

    /**
     * Returns the course roles with mail capability visible by the given user.
     *
     * @param user $user User.
     * @return string[] Array of role names, indexed by ID.
     */
    public function get_viewable_roles(user $user): array {
        $result = [];
        [$needed, $forbidden] = get_roles_with_cap_in_context($this->get_context(), 'local/mail:usemail');
        foreach (get_viewable_roles($this->get_context(), $user->id) as $roleid => $rolename) {
            if (isset($needed[$roleid]) && !isset($forbidden[$roleid])) {
                $result[$roleid] = $rolename;
            }
        }
        return $result;
    }

    /**
     * URL of the course.
     *
     * @return string
     */
    public function url(): string {
        $url = new \moodle_url('/course/view.php', ['id' => $this->id]);
        return $url->out(false);
    }
}
