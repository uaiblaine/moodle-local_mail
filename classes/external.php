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
 * SPDX-FileCopyrightText: 2017-2026 Albert Gasset <albertgasset@fsfe.org>
 * SPDX-FileCopyrightText: 2023-2024 Proyecto UNIMOODLE <direccion.area.estrategia.digital@uva.es>
 * SPDX-FileCopyrightText: 2026 Gaël B <g.bordas@boginfo.fr>
 * SPDX-FileCopyrightText: 2026 Jorge Matamala <jorge.matamala@iacc.cl>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail;

use core_external\external_api;
use core_external\external_multiple_structure;
use core_external\external_format_value;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use core_external\util;

/**
 * External functions that implement the web service API used by the user interface.
 *
 * @package    local_mail
 * @copyright  2017-2026 Albert Gasset, Proyecto UNIMOODLE, Gaël B, Jorge Matamala
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class external extends external_api {
    /**
     * Returns the parameter description of the get_settings external function.
     *
     * @return external_function_parameters Empty parameter list.
     */
    public static function get_settings_parameters() {
        return new external_function_parameters([]);
    }

    /**
     * Returns the plugin settings needed by the user interface.
     *
     * @return array Settings of the plugin, indexed by setting name.
     */
    public static function get_settings() {
        self::validate_call(self::get_settings_parameters(), func_get_args());

        return (array) settings::get();
    }

    /**
     * Returns the structure of the settings returned by the get_settings external function.
     *
     * @return external_single_structure Structure of the returned settings.
     */
    public static function get_settings_returns() {
        return new external_single_structure([
            'enablebackup' => new external_value(
                PARAM_BOOL,
                'Backup and restore enabled'
            ),
            'maxrecipients' => new external_value(
                PARAM_INT,
                'Maximum number of recipients allowed per message'
            ),
            'usersearchlimit' => new external_value(
                PARAM_INT,
                'Maximum number of results displayed in the user search'
            ),
            'maxfiles' => new external_value(
                PARAM_INT,
                'Maximum size of attachments allowed per message'
            ),
            'maxbytes' => new external_value(
                PARAM_INT,
                'Maximum size of attachments allowed per message'
            ),
            'autosaveinterval' => new external_value(
                PARAM_INT,
                'Interval in seconds between automatic draft saves'
            ),
            'globaltrays' => new external_multiple_structure(
                new external_value(PARAM_ALPHA, 'Type of ray: "starred", "sent", "drafts" or "trash"'),
                'Global trays displayed in menus'
            ),
            'coursetrays' => new external_value(
                PARAM_ALPHA,
                'Course trays displayed in menus: "none", "unread", or "all"'
            ),
            'coursetraysname' => new external_value(
                PARAM_ALPHA,
                'Type of course name displayed in menus: "shortname" or "fullname"'
            ),
            'coursebadges' => new external_value(
                PARAM_ALPHA,
                'Type of course name displayed in messagess: "hidden", "shortname", or "fullname"'
            ),
            'coursebadgeslength' => new external_value(
                PARAM_INT,
                'Course badges are truncated to this approximate length'
            ),
            'retentionenabled' => new external_value(
                PARAM_BOOL,
                'Whether the retention policy removes old mail automatically'
            ),
            'retentionupdatesdays' => new external_value(
                PARAM_INT,
                'Days before updates are moved to the trash, or 0 to never move them'
            ),
            'retentionupdatestrashdays' => new external_value(
                PARAM_INT,
                'Days updates stay in the trash before being removed, or 0 to keep them'
            ),
            'retentiontrashdays' => new external_value(
                PARAM_INT,
                'Days any other mail stays in the trash before being removed, or 0 to keep it'
            ),
            'retentionpurge' => new external_value(
                PARAM_BOOL,
                'Whether messages nobody holds any more are deleted with their attachments'
            ),
            'filterbycourse' => new external_value(
                PARAM_ALPHA,
                'Type of course name used in the filter by course: "hidden", "shortname" or "fullname"'
            ),
            'incrementalsearch' => new external_value(
                PARAM_BOOL,
                'Incremental search enabled',
            ),
            'incrementalsearchlimit' => new external_value(
                PARAM_INT,
                'Maximum number of recent messages included in incremental search',
            ),
            'courselink' => new external_value(
                PARAM_ALPHA,
                'Type of course name displayed in the course link: "hidden", "shortname" or "fullname"'
            ),
            'messageprocessors' => new external_multiple_structure(
                new external_single_structure([
                    'name' => new external_value(PARAM_PLUGIN, 'Name of the message processor'),
                    'displayname' => new external_value(PARAM_RAW, 'Display name of the message processor'),
                    'enabled' => new external_value(PARAM_BOOL, 'Message processor is enabled'),
                    'locked' => new external_value(PARAM_BOOL, 'Message processor is locked'),
                ])
            ),
        ]);
    }

    /**
     * Returns the parameter description of the get_strings external function.
     *
     * @return external_function_parameters Empty parameter list.
     */
    public static function get_strings_parameters() {
        return new external_function_parameters([]);
    }

    /**
     * Returns all the language strings used by the user interface.
     *
     * @return array Localized strings, indexed by string identifier.
     */
    public static function get_strings() {
        self::validate_call(self::get_strings_parameters(), func_get_args());

        return output\strings::get_all();
    }

    /**
     * Returns the structure of the strings returned by the get_strings external function.
     *
     * @return external_single_structure One raw value per language string identifier.
     */
    public static function get_strings_returns() {
        $stringkeys = [];
        foreach (output\strings::get_ids() as $id) {
            $stringkeys[$id] = new external_value(PARAM_RAW, 'Localized content of language string "' . $id . '"');
        }
        return new external_single_structure($stringkeys);
    }

    /**
     * Returns the parameter description of the get_preferences external function.
     *
     * @return external_function_parameters Empty parameter list.
     */
    public static function get_preferences_parameters() {
        return new external_function_parameters([]);
    }

    /**
     * Returns the mail preferences of the current user.
     *
     * @return array Preferences of the current user.
     */
    public static function get_preferences() {
        self::validate_call(self::get_preferences_parameters(), func_get_args());

        return self::get_preferences_raw();
    }

    /**
     * Reads the mail preferences of the current user, without validating an external call.
     *
     * @return array Preferences with keys "perpage", "markasread" and "notifications".
     */
    public static function get_preferences_raw() {
        $result = [
            'perpage' => max(5, min(100, (int) get_user_preferences('local_mail_mailsperpage', 10))),
            'markasread' => (bool) get_user_preferences('local_mail_markasread', 0),
            'notifications' => [],
        ];

        if (!get_config('message', 'local_mail_mail_disable')) {
            $configenabled = get_config('message', 'message_provider_local_mail_mail_enabled');
            $prefenabled = get_user_preferences('message_provider_local_mail_mail_enabled');
            foreach (get_message_processors(true) as $processor) {
                $enabled = explode(',', $prefenabled === null ? $configenabled : $prefenabled);
                if (array_search($processor->name, $enabled) !== false) {
                    $result['notifications'][] = $processor->name;
                }
            }
        }

        return $result;
    }

    /**
     * Returns the structure of the preferences returned by the get_preferences external function.
     *
     * @return external_single_structure Structure of the returned preferences.
     */
    public static function get_preferences_returns() {
        return new external_single_structure([
            'perpage' => new external_value(PARAM_INT, 'Number of messages to display per page (5-100)'),
            'markasread' => new external_value(PARAM_BOOL, 'Mark new messages as read if a notification is sent'),
            'notifications' => new external_multiple_structure(
                new external_value(PARAM_PLUGIN, 'Name of the message processor')
            ),
        ]);
    }

    /**
     * Returns the parameter description of the set_preferences external function.
     *
     * @return external_function_parameters Description of the preferences to update.
     */
    public static function set_preferences_parameters() {
        return new external_function_parameters([
            'preferences' => new external_single_structure([
                'perpage' => new external_value(
                    PARAM_INT,
                    'Number of messages to display per page (5-100)',
                    VALUE_OPTIONAL
                ),
                'markasread' => new external_value(
                    PARAM_BOOL,
                    'Mark new messages as read if a notification is sent',
                    VALUE_OPTIONAL
                ),
                'notifications' => new external_multiple_structure(
                    new external_value(PARAM_PLUGIN, 'Name of the message processor'),
                    'Notifications',
                    VALUE_OPTIONAL
                ),
            ]),
        ]);
    }

    /**
     * Updates the mail preferences of the current user.
     *
     * @return null Always null.
     * @throws \invalid_parameter_exception If a preference has an invalid value.
     */
    public static function set_preferences() {
        $params = self::validate_call(self::set_preferences_parameters(), func_get_args());

        if (isset($params['preferences']['perpage'])) {
            if ($params['preferences']['perpage'] < 5 || $params['preferences']['perpage'] > 100) {
                throw new \invalid_parameter_exception('"perpage" must be between 5 and 100');
            }
        }

        if (isset($params['preferences']['perpage'])) {
            set_user_preference('local_mail_mailsperpage', $params['preferences']['perpage']);
        }

        if (isset($params['preferences']['markasread'])) {
            set_user_preference('local_mail_markasread', $params['preferences']['markasread']);
        }

        if (isset($params['preferences']['notifications'])) {
            $processornames = array_column(get_message_processors(true), 'name');
            if (array_diff($params['preferences']['notifications'], $processornames)) {
                throw new \invalid_parameter_exception('"notifications" must contain message processor names');
            }
            $enabled = implode(',', $params['preferences']['notifications']);
            set_user_preference('message_provider_local_mail_mail_enabled', $enabled);
        }

        return null;
    }

    /**
     * Returns the result description of the set_preferences external function.
     *
     * @return null The function returns no value.
     */
    public static function set_preferences_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the get_courses external function.
     *
     * @return external_function_parameters Empty parameter list.
     */
    public static function get_courses_parameters() {
        return new external_function_parameters([]);
    }

    /**
     * Returns the courses in which the current user can read mail.
     *
     * @return array Courses of the user, with their number of unread messages and drafts.
     */
    public static function get_courses() {
        self::validate_call(self::get_courses_parameters(), func_get_args());

        return self::get_courses_raw();
    }

    /**
     * Fetches the courses of the current user, without validating an external call.
     *
     * @return array Courses of the user, with their number of unread messages and drafts.
     */
    public static function get_courses_raw() {
        $user = self::current_user();
        $courses = course::get_by_user($user);
        $writable = course::get_writable_by_user($user);

        if (!$courses) {
            return [];
        }

        $search = new message_search($user);
        $search->roles = [message::ROLE_TO, message::ROLE_CC, message::ROLE_BCC];
        $search->unread = true;
        $unread = $search->count_per_course();

        /*
         * A second sweep, for the badge on the updates tray. It is deliberately a
         * separate count rather than a second dimension on the one above:
         * count_per_course() selects the course id first and get_records_sql keys on the
         * first column, so grouping by category as well would silently overwrite rows.
         *
         * Note that unread keeps its meaning of every unread message received, both
         * categories. The inbox badge subtracts this one, while course trays keep using
         * the total -- redefining it would hide a course whose only unread mail is
         * generated, on sites that only list courses with unread messages.
         */
        $search = new message_search($user);
        $search->roles = [message::ROLE_TO, message::ROLE_CC, message::ROLE_BCC];
        $search->unread = true;
        $search->category = message::CATEGORY_UPDATES;
        $unreadupdates = $search->count_per_course();

        $search = new message_search($user);
        $search->roles = [message::ROLE_FROM];
        $search->draft = true;
        $drafts = $search->count_per_course();

        $categorynames = self::get_category_names($user, $courses);

        $result = [];
        foreach ($courses as $course) {
            $context = $course->get_context();
            $result[] = [
                'id' => $course->id,
                'shortname' => util::format_string($course->shortname, $context),
                'fullname' => util::format_string($course->fullname, $context),
                'visible' => $course->visible,
                'groupmode' => $course->groupmode,
                'unread' => $unread[$course->id] ?? 0,
                'unreadupdates' => $unreadupdates[$course->id] ?? 0,
                'drafts' => $drafts[$course->id] ?? 0,
                'canwrite' => isset($writable[$course->id]),
                'categoryname' => $categorynames[$course->category] ?? '',
            ];
        }

        return $result;
    }

    /**
     * Returns the names of the categories of some courses that a user can view.
     *
     * Only the direct category of each course, never its ancestors. The test is the one core
     * applies before listing a category, {@see \core_course_category::can_view_category()}: a
     * hidden category, or one without "moodle/category:viewcourselist", is left out, so its
     * name never reaches a student enrolled in a course inside it. A site with a single
     * visible category gets no names, since that category tells nobody anything.
     *
     * @param user $user User who views the names.
     * @param course[] $courses Courses.
     * @return string[] Formatted names, indexed by category ID.
     */
    private static function get_category_names(user $user, array $courses): array {
        global $DB;

        if (!$courses || \core_course_category::is_simple_site()) {
            return [];
        }

        $ids = array_unique(array_map(fn(course $course): int => $course->category, $courses));
        $records = $DB->get_records_list('course_categories', 'id', $ids, '', 'id, name, visible');

        $names = [];
        foreach ($records as $record) {
            if (\core_course_category::can_view_category($record, $user->id)) {
                $names[$record->id] = util::format_string($record->name, \context_coursecat::instance($record->id));
            }
        }

        return $names;
    }

    /**
     * Returns the structure of the courses returned by the get_courses external function.
     *
     * @return external_multiple_structure Structure of the returned courses.
     */
    public static function get_courses_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Id of the course'),
                'shortname' => new external_value(PARAM_RAW, 'Short name of the course'),
                'fullname' => new external_value(PARAM_RAW, 'Full name of the course'),
                'visible' => new external_value(PARAM_BOOL, 'Course visibility'),
                'groupmode' => new external_value(PARAM_INT, 'Group mode: 0 (no), 1 (separate) or 2 (visible)'),
                'unread' => new external_value(PARAM_INT, 'Number of unread messages, of both categories'),
                'unreadupdates' => new external_value(PARAM_INT, 'Number of unread messages in the updates category'),
                'drafts' => new external_value(PARAM_INT, 'Number of drafts'),
                'canwrite' => new external_value(PARAM_BOOL, 'Whether the user can write mail in the course'),
                'categoryname' => new external_value(PARAM_RAW, 'Name of the course category, empty if the user cannot view it'),
            ])
        );
    }

    /**
     * Returns the parameter description of the get_labels external function.
     *
     * @return external_function_parameters Empty parameter list.
     */
    public static function get_labels_parameters() {
        return new external_function_parameters([]);
    }

    /**
     * Returns the labels of the current user.
     *
     * @return array Labels of the user, with their number of unread messages per course.
     */
    public static function get_labels() {
        self::validate_call(self::get_labels_parameters(), func_get_args());

        return self::get_labels_raw();
    }

    /**
     * Fetches the labels of the current user, without validating an external call.
     *
     * @return array Labels of the user, with their number of unread messages per course.
     */
    public static function get_labels_raw() {
        $result = [];

        $user = self::current_user();

        $search = new message_search($user);
        $search->roles = [message::ROLE_TO, message::ROLE_CC, message::ROLE_BCC];
        $search->unread = true;
        $unread = $search->count_per_label();

        foreach (label::get_by_user($user) as $label) {
            $labelresult = [
                'id' => $label->id,
                'name' => $label->name,
                'color' => $label->color,
                'unread' => array_sum($unread[$label->id] ?? []),
                'courses' => [],
            ];
            foreach ($unread[$label->id] ?? [] as $courseid => $courseunread) {
                $labelresult['courses'][] = ['id' => $courseid, 'unread' => $courseunread];
            }
            $result[] = $labelresult;
        }

        return $result;
    }

    /**
     * Returns the structure of the labels returned by the get_labels external function.
     *
     * @return external_multiple_structure Structure of the returned labels.
     */
    public static function get_labels_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Id of the label'),
                'name' => new external_value(PARAM_RAW, 'Nane of the label'),
                'color' => new external_value(PARAM_ALPHA, 'Color of the label'),
                'unread' => new external_value(PARAM_INT, 'Number of unread messages'),
                'courses' => new external_multiple_structure(
                    new external_single_structure([
                        'id' => new external_value(PARAM_INT, 'Id of the course'),
                        'unread' => new external_value(PARAM_INT, 'Number of unread messages'),
                    ]),
                ),
            ])
        );
    }

    /**
     * Returns the description of the query parameter shared by the message search functions.
     *
     * @return external_single_structure Description of a message search query.
     */
    private static function message_query_parameters() {
        return new external_single_structure([
            'courseid' => new external_value(
                PARAM_INT,
                'Search messages in this course',
                VALUE_DEFAULT,
                0
            ),
            'labelid' => new external_value(
                PARAM_INT,
                'Search messages with this label',
                VALUE_DEFAULT,
                0
            ),
            'draft' => new external_value(
                PARAM_BOOL,
                'Search messages with this draft status',
                VALUE_OPTIONAL
            ),
            'roles' => new external_multiple_structure(
                new external_value(PARAM_ALPHA, 'Role: "from", "to", "cc" or "bcc"'),
                'Search messages in which the user has one of these roles',
                VALUE_DEFAULT,
                []
            ),
            'category' => new external_value(
                PARAM_ALPHA,
                'Search messages of this category: "primary" or "updates"',
                VALUE_OPTIONAL
            ),
            'unread' => new external_value(
                PARAM_BOOL,
                'Search messages with this unread status',
                VALUE_OPTIONAL
            ),
            'starred' => new external_value(
                PARAM_BOOL,
                'Search messages with this starred status',
                VALUE_OPTIONAL
            ),
            'deleted' => new external_value(
                PARAM_BOOL,
                'Search deleted messages.',
                VALUE_DEFAULT,
                false
            ),
            'content' => new external_value(
                PARAM_RAW,
                'Search messages with this text in ',
                VALUE_DEFAULT,
                ''
            ),
            'sendername' => new external_value(
                PARAM_RAW,
                'Text to search the name of the sender',
                VALUE_DEFAULT,
                ''
            ),
            'recipientname' => new external_value(
                PARAM_RAW,
                'Text to search the names of the recipients',
                VALUE_DEFAULT,
                ''
            ),
            'withfilesonly' => new external_value(
                PARAM_BOOL,
                'Search only messages with attachments',
                VALUE_DEFAULT,
                false
            ),
            'maxtime' => new external_value(
                PARAM_INT,
                'Searh only messages older than this timestamp',
                VALUE_DEFAULT,
                0
            ),
            'startid' => new external_value(
                PARAM_INT,
                'Start searching from the position of this message (excluded).',
                VALUE_DEFAULT,
                0
            ),
            'stopid' => new external_value(
                PARAM_INT,
                'Stop serching at the position of this message (excluded).',
                VALUE_DEFAULT,
                0
            ),
            'reverse' => new external_value(
                PARAM_BOOL,
                'Search messages from older to newer instead of from newer to older.',
                VALUE_DEFAULT,
                false
            ),
        ]);
    }

    /**
     * Builds a message search from a validated query parameter.
     *
     * @param array $query Validated query parameter of an external function.
     * @return message_search Search that corresponds to the query.
     * @throws exception If the course or the label is not accessible to the user.
     * @throws \invalid_parameter_exception If the query contains an invalid role name.
     */
    private static function validate_query_parameter(array $query): message_search {
        $user = self::current_user();

        $search = new message_search($user);

        if ($query['courseid']) {
            $search->course = course::get($query['courseid']);
            if (!$user->can_read_mail($search->course)) {
                throw new exception('errorcoursenotfound', $search->course->id);
            }
        }

        if ($query['labelid']) {
            $search->label = label::get($query['labelid']);
            if ($search->label->userid != $user->id) {
                throw new exception('errorlabelnotfound', $search->label->id);
            }
        }

        if (isset($query['draft'])) {
            $search->draft = $query['draft'];
        }

        foreach ($query['roles'] as $rolename) {
            $role = array_search($rolename, message::role_names());
            if ($role === false) {
                throw new \invalid_parameter_exception('invalid role: ' . $rolename);
            }
            $search->roles[] = $role;
        }

        if (isset($query['category'])) {
            $categories = [
                'primary' => message::CATEGORY_PRIMARY,
                'updates' => message::CATEGORY_UPDATES,
            ];
            if (!isset($categories[$query['category']])) {
                throw new \invalid_parameter_exception('invalid category: ' . $query['category']);
            }
            $search->category = $categories[$query['category']];
        }

        if (isset($query['unread'])) {
            $search->unread = $query['unread'];
        }

        if (isset($query['starred'])) {
            $search->starred = $query['starred'];
        }

        $search->deleted = $query['deleted'];
        $search->content = $query['content'];
        $search->sendername = $query['sendername'];
        $search->recipientname = $query['recipientname'];
        $search->withfilesonly = $query['withfilesonly'];
        $search->maxtime = $query['maxtime'];

        if ($query['startid']) {
            $search->startid = $query['startid'];
        }

        if ($query['stopid']) {
            $search->stopid = $query['stopid'];
        }

        $search->reverse = $query['reverse'];

        return $search;
    }

    /**
     * Returns the parameter description of the count_messages external function.
     *
     * @return external_function_parameters Description of the search query.
     */
    public static function count_messages_parameters() {
        return new external_function_parameters([
            'query' => self::message_query_parameters(),
        ]);
    }

    /**
     * Counts the messages of the current user that match a search query.
     *
     * @return int Number of matching messages.
     */
    public static function count_messages() {
        $params = self::validate_call(self::count_messages_parameters(), func_get_args());

        $search = self::validate_query_parameter($params['query']);

        return $search->count();
    }

    /**
     * Returns the result description of the count_messages external function.
     *
     * @return external_value Number of matching messages.
     */
    public static function count_messages_returns() {
        return new external_value(PARAM_INT, 'Number of messages');
    }

    /**
     * Returns the parameter description of the search_messages external function.
     *
     * @return external_function_parameters Description of the search query and the pagination.
     */
    public static function search_messages_parameters() {
        return new external_function_parameters([
            'query' => self::message_query_parameters(),
            'offset' => new external_value(
                PARAM_INT,
                'Skip this number of messages',
                VALUE_DEFAULT,
                0
            ),
            'limit' => new external_value(
                PARAM_INT,
                'Maximum number of messages',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Searches the messages of the current user and returns a page of results.
     *
     * @return array Data of the found messages.
     */
    public static function search_messages() {
        $params = self::validate_call(self::search_messages_parameters(), func_get_args());

        $search = self::validate_query_parameter($params['query']);

        $messages = $search->get($params['offset'], $params['limit']);

        return self::search_messages_response($search->user, $messages);
    }

    /**
     * Converts messages to the response format of the message search functions.
     *
     * @param user $user User from whose point of view the messages are described.
     * @param message[] $messages Messages to convert.
     * @return array Data of the messages, ready to be returned by an external function.
     */
    public static function search_messages_response(user $user, array $messages) {
        $renderer = \local_mail\output\renderer::get_instance();

        // Recipients of the drafts of the page that can be named, with one search per course.
        $draftcourses = [];
        $draftrecipientids = [];
        foreach ($messages as $message) {
            if ($message->draft) {
                $draftcourses[$message->course->id] = $message->course;
                foreach ($message->recipients() as $recipient) {
                    $draftrecipientids[$message->course->id][$recipient->id] = $recipient->id;
                }
            }
        }
        $nameable = [];
        foreach ($draftcourses as $courseid => $course) {
            $nameable[$courseid] = user_search::nameable_recipients($user, $course, $draftrecipientids[$courseid] ?? []);
        }

        $result = [];

        foreach ($messages as $message) {
            $course = $message->course;
            $context = $course->get_context();
            $sender = $message->sender();
            $override = has_capability('moodle/site:viewfullnames', $context);
            $recipients = [];
            foreach ($message->recipients() as $recipient) {
                $role = $message->role($recipient);
                if ($role == message::ROLE_BCC && $user->id != $recipient->id && $user->id != $sender->id) {
                    continue;
                }
                if ($message->draft && !isset($nameable[$course->id][$recipient->id])) {
                    $recipients[] = self::withheld_recipient_response($role, $recipient);
                    continue;
                }
                $recipients[] = [
                    'type' => message::role_names()[$message->role($recipient)],
                    'id' => $recipient->id,
                    'firstname' => $recipient->firstname,
                    'lastname' => $recipient->lastname,
                    'fullname' => $recipient->fullname($override),
                    'pictureurl' => $recipient->picture_url(),
                    'profileurl' => $recipient->profile_url($course),
                    'sortorder' => $recipient->sortorder(),
                ];
            }
            $labels = [];
            foreach ($message->get_labels($user) as $label) {
                $labels[] = [
                    'id' => $label->id,
                    'name' => $label->name,
                    'color' => $label->color,
                ];
            }
            $result[] = [
                'id' => $message->id,
                'subject' => $message->subject,
                'numattachments' => $message->attachments,
                'draft' => $message->draft,
                'time' => $message->time,
                'shorttime' => $renderer->formatted_time($message->time),
                'fulltime' => $renderer->formatted_time($message->time, true),
                'unread' => $message->unread($user),
                'starred' => $message->starred($user),
                'deleted' => $message->deleted($user) != message::NOT_DELETED,
                'course' => [
                    'id' => $course->id,
                    'shortname' => util::format_string($course->shortname, $context),
                    'fullname' => util::format_string($course->fullname, $context),
                    'visible' => $course->visible,
                    'groupmode' => $course->groupmode,
                ],
                'sender' => [
                    'id' => $sender->id,
                    'firstname' => $sender->firstname,
                    'lastname' => $sender->lastname,
                    'fullname' => $sender->fullname($override),
                    'pictureurl' => $sender->picture_url(),
                    'profileurl' => $sender->profile_url($course),
                    'sortorder' => $sender->sortorder(),
                ],
                'recipients' => $recipients,
                'labels' => $labels,
            ];
        }

        return $result;
    }

    /**
     * Describes a recipient of a draft whose identity is withheld from its author.
     *
     * See {@see user_search::nameable_recipients()}. The id stays so that the form can still list
     * and remove them. The sort key puts them after the named recipients without reading their
     * names.
     *
     * @param int $role Role of the recipient, a message ROLE_* constant.
     * @param user $recipient Recipient.
     * @return array Data of the recipient, ready to be returned by an external function.
     */
    private static function withheld_recipient_response(int $role, user $recipient): array {
        return [
            'type' => message::role_names()[$role],
            'id' => $recipient->id,
            'firstname' => '',
            'lastname' => '',
            'fullname' => get_string('unavailablerecipient', 'local_mail'),
            'pictureurl' => '',
            'profileurl' => '',
            'sortorder' => sprintf("1\n\n\n%010d", $recipient->id),
        ];
    }

    /**
     * Returns the structure of the messages returned by the search_messages external function.
     *
     * @return external_multiple_structure Structure of the returned messages.
     */
    public static function search_messages_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Id of the message'),
                'subject' => new external_value(PARAM_RAW, 'Subject of the message'),
                'numattachments' => new external_value(PARAM_INT, 'Number of attachments'),
                'draft' => new external_value(PARAM_BOOL, 'Draft status'),
                'time' => new external_value(PARAM_INT, 'Time of the message'),
                'shorttime' => new external_value(PARAM_RAW, 'Formatted short time'),
                'fulltime' => new external_value(PARAM_RAW, 'Formatted full time'),
                'unread' => new external_value(PARAM_BOOL, 'Unread status'),
                'starred' => new external_value(PARAM_BOOL, 'Starred status'),
                'deleted' => new external_value(PARAM_BOOL, 'Deleted status'),
                'course' => new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Id of the course'),
                    'shortname' => new external_value(PARAM_RAW, 'Short name of the course'),
                    'fullname' => new external_value(PARAM_RAW, 'Full name of the course'),
                    'visible' => new external_value(PARAM_BOOL, 'Course visibility'),
                    'groupmode' => new external_value(PARAM_INT, 'Group mode: 0 (no), 1 (separate) or 2 (visible)'),
                ], '', VALUE_OPTIONAL),
                'sender' => new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Id of the user'),
                    'firstname' => new external_value(PARAM_NOTAGS, 'First name of the user'),
                    'lastname' => new external_value(PARAM_NOTAGS, 'Last name of the user'),
                    'fullname' => new external_value(PARAM_NOTAGS, 'Full name of the user'),
                    'pictureurl' => new external_value(PARAM_URL, 'User image URL', VALUE_OPTIONAL),
                    'profileurl' => new external_value(PARAM_URL, 'User profile URL'),
                    'sortorder' => new external_value(PARAM_RAW, 'User sort order'),
                ]),
                'recipients' => new external_multiple_structure(
                    new external_single_structure([
                        'type' => new external_value(PARAM_ALPHA, 'Role of the user: "to", "cc" or "bcc"'),
                        'id' => new external_value(PARAM_INT, 'Id of the user'),
                        'firstname' => new external_value(PARAM_NOTAGS, 'First name of the user'),
                        'lastname' => new external_value(PARAM_NOTAGS, 'Last name of the user'),
                        'fullname' => new external_value(PARAM_NOTAGS, 'Full name of the user'),
                        'pictureurl' => new external_value(PARAM_URL, 'User image URL'),
                        'profileurl' => new external_value(PARAM_URL, 'User profile URL'),
                        'sortorder' => new external_value(PARAM_RAW, 'User sort order'),
                    ])
                ),
                'labels' => new external_multiple_structure(
                    new external_single_structure([
                        'id' => new external_value(PARAM_INT, 'Id of the label'),
                        'name' => new external_value(PARAM_RAW, 'Name of the label'),
                        'color' => new external_value(PARAM_ALPHA, 'Color of the label'),
                    ])
                ),
            ])
        );
    }

    /**
     * Returns the parameter description of the get_message external function.
     *
     * @return external_function_parameters Description of the message identifier.
     */
    public static function get_message_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'ID of the message'),
        ]);
    }

    /**
     * Returns the full content of a message, including attachments and references.
     *
     * @return array Data of the message.
     * @throws exception If the message is not accessible to the user.
     */
    public static function get_message() {
        $params = self::validate_call(self::get_message_parameters(), func_get_args());

        $user = self::current_user();

        $message = message::get($params['messageid']);

        if (!$user->can_view_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }

        return self::get_message_response($user, $message);
    }

    /**
     * Builds the full response of a message, including attachments, references and labels.
     *
     * @param user $user User from whose point of view the message is described.
     * @param message $message Message to convert.
     * @return array Data of the message, ready to be returned by an external function.
     */
    public static function get_message_response(user $user, message $message) {
        global $OUTPUT, $PAGE;

        $renderer = \local_mail\output\renderer::get_instance();

        $PAGE->initialise_theme_and_output();
        $OUTPUT->header(); // Hack alert: Forcing bootstrap_renderer to initiate moodle page.
        $PAGE->start_collecting_javascript_requirements();

        $course = $message->course;
        $context = $course->get_context();
        $sender = $message->sender();
        $override = has_capability('moodle/site:viewfullnames', $context);

        $result = [
            'id' => $message->id,
            'subject' => $message->subject,
            'content' => $renderer->formatted_message_content($message),
            'format' => FORMAT_HTML,
            'numattachments' => $message->attachments,
            'draft' => $message->draft,
            'time' => $message->time,
            'shorttime' => $renderer->formatted_time($message->time),
            'fulltime' => $renderer->formatted_time($message->time, true),
            'unread' => $message->unread($user),
            'starred' => $message->starred($user),
            'deleted' => (bool) $message->deleted($user),
            'course' => [
                'id' => $course->id,
                'shortname' => util::format_string($course->shortname, $context),
                'fullname' => util::format_string($course->fullname, $context),
                'visible' => $course->visible,
                'groupmode' => $course->groupmode,
            ],
            'sender' => [
                'id' => $sender->id,
                'firstname' => $sender->firstname,
                'lastname' => $sender->lastname,
                'fullname' => $sender->fullname($override),
                'pictureurl' => $sender->picture_url(),
                'profileurl' => $sender->profile_url($course),
                'sortorder' => $sender->sortorder(),
            ],
            'recipients' => [],
            'attachments' => [],
            'references' => [],
            'labels' => [],
        ];

        $fs = get_file_storage();
        $files = $fs->get_area_files($context->id, 'local_mail', 'message', $message->id, 'filename', false);
        foreach ($files as $file) {
            $result['attachments'][] = [
                'filepath' => $file->get_filepath(),
                'filename' => $file->get_filename(),
                'filesize' => (int) $file->get_filesize(),
                'mimetype' => $file->get_mimetype(),
                'fileurl' => $renderer->file_url($file),
                'iconurl' => $renderer->file_icon_url($file),
            ];
        }

        $recipients = $message->recipients();

        $validrecipients = [];
        if ($recipients) {
            // To a search, an empty list of IDs is no filter: it would load everybody the user may mail.
            $search = new user_search($user, $course);
            $search->include = array_column($recipients, 'id');
            $validrecipients = $search->get();
        }

        $nameablerecipients = [];
        if ($message->draft) {
            $nameablerecipients = user_search::nameable_recipients($user, $course, array_column($recipients, 'id'));
        }

        foreach ($recipients as $recipient) {
            $role = $message->role($recipient);
            if ($role == message::ROLE_BCC && $user->id != $recipient->id && $user->id != $sender->id) {
                continue;
            }
            $isvalid = isset($validrecipients[$recipient->id]);
            if ($message->draft && !isset($nameablerecipients[$recipient->id])) {
                $result['recipients'][] = self::withheld_recipient_response($role, $recipient) + ['isvalid' => false];
                continue;
            }
            $result['recipients'][] = [
                'type' => message::role_names()[$role],
                'id' => $recipient->id,
                'firstname' => $recipient->firstname,
                'lastname' => $recipient->lastname,
                'fullname' => $recipient->fullname($override),
                'pictureurl' => $recipient->picture_url(),
                'profileurl' => $recipient->profile_url($course),
                'sortorder' => $recipient->sortorder(),
                'isvalid' => $isvalid,
            ];
        }

        foreach ($message->get_references() as $ref) {
            /*
             * Skip a reference the user took part in but can no longer view (deleted by them
             * or by retention), so a reply does not hand it back. A user added to the thread
             * without having taken part still sees the history, since the reply is unreadable
             * otherwise. Keep in step with user::can_view_files(): if the two rules differ, a
             * URL that is no longer rendered would still serve the file.
             */
            if ($ref->has_participant($user) && !$user->can_view_message($ref)) {
                continue;
            }

            $attachments = [];
            $files = $fs->get_area_files($context->id, 'local_mail', 'message', $ref->id, 'filename', false);

            foreach ($files as $file) {
                $attachments[] = [
                    'filepath' => $file->get_filepath(),
                    'filename' => $file->get_filename(),
                    'filesize' => (int) $file->get_filesize(),
                    'mimetype' => $file->get_mimetype(),
                    'fileurl' => $renderer->file_url($file),
                    'iconurl' => $renderer->file_icon_url($file),
                ];
            }

            $refsender = $ref->sender();

            $result['references'][] = [
                'id' => $ref->id,
                'subject' => $ref->subject,
                'content' => $renderer->formatted_message_content($ref),
                'format' => FORMAT_HTML,
                'time' => $ref->time,
                'shorttime' => $renderer->formatted_time($ref->time),
                'fulltime' => $renderer->formatted_time($ref->time, true),
                'sender' => [
                    'id' => $refsender->id,
                    'firstname' => $refsender->firstname,
                    'lastname' => $refsender->lastname,
                    'fullname' => $refsender->fullname($override),
                    'pictureurl' => $refsender->picture_url(),
                    'profileurl' => $refsender->profile_url($course),
                    'sortorder' => $refsender->sortorder(),
                ],
                'attachments' => $attachments,
            ];
        }

        foreach ($message->get_labels($user) as $label) {
            $result['labels'][] = [
                'id' => $label->id,
                'name' => $label->name,
                'color' => $label->color,
            ];
        }

        $result['javascript'] = $PAGE->requires->get_end_code();
        $PAGE->end_collecting_javascript_requirements();

        return $result;
    }

    /**
     * Returns the structure of the message returned by the get_message external function.
     *
     * @return external_single_structure Structure of the returned message.
     */
    public static function get_message_returns() {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Id of the message'),
            'subject' => new external_value(PARAM_RAW, 'Subject of the message'),
            'content' => new external_value(PARAM_RAW, 'Content of the message'),
            'format' => new external_format_value('Format of the message content'),
            'numattachments' => new external_value(PARAM_INT, 'Number of attachments'),
            'draft' => new external_value(PARAM_BOOL, 'Draft status'),
            'time' => new external_value(PARAM_INT, 'Time of the message'),
            'shorttime' => new external_value(PARAM_RAW, 'Formatted short time'),
            'fulltime' => new external_value(PARAM_RAW, 'Formatted full time'),
            'unread' => new external_value(PARAM_BOOL, 'Unread status'),
            'starred' => new external_value(PARAM_BOOL, 'Starred status'),
            'deleted' => new external_value(PARAM_BOOL, 'Deleted status'),
            'course' => new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Id of the course'),
                'shortname' => new external_value(PARAM_RAW, 'Short name of the course'),
                'fullname' => new external_value(PARAM_RAW, 'Full name of the course'),
                'visible' => new external_value(PARAM_BOOL, 'Course visibility'),
                'groupmode' => new external_value(PARAM_INT, 'Group mode: 0 (no), 1 (separate) or 2 (visible)'),
            ]),
            'sender' => new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Id of the user'),
                'firstname' => new external_value(PARAM_NOTAGS, 'First name of the user'),
                'lastname' => new external_value(PARAM_NOTAGS, 'Last name of the user'),
                'fullname' => new external_value(PARAM_NOTAGS, 'Full name of the user'),
                'pictureurl' => new external_value(PARAM_URL, 'User image URL'),
                'profileurl' => new external_value(PARAM_URL, 'User profile URL'),
                'sortorder' => new external_value(PARAM_RAW, 'User sort order'),
            ]),
            'recipients' => new external_multiple_structure(
                new external_single_structure([
                    'type' => new external_value(PARAM_ALPHA, 'Role of the user: "to", "cc" or "bcc"'),
                    'id' => new external_value(PARAM_INT, 'Id of the user'),
                    'firstname' => new external_value(PARAM_NOTAGS, 'First name of the user'),
                    'lastname' => new external_value(PARAM_NOTAGS, 'Last name of the user'),
                    'fullname' => new external_value(PARAM_NOTAGS, 'Full name of the user'),
                    'pictureurl' => new external_value(PARAM_URL, 'User image URL'),
                    'profileurl' => new external_value(PARAM_URL, 'User profile URL'),
                    'sortorder' => new external_value(PARAM_RAW, 'User sort order'),
                    'isvalid' => new external_value(PARAM_BOOL, 'This user can receive messages.'),
                ])
            ),
            'attachments' => new external_multiple_structure(
                new external_single_structure([
                    'filepath' => new external_value(PARAM_PATH, 'File directory'),
                    'filename' => new external_value(PARAM_FILE, 'File name'),
                    'mimetype' => new external_value(PARAM_RAW, 'Mime type'),
                    'filesize' => new external_value(PARAM_INT, 'File size'),
                    'fileurl'  => new external_value(PARAM_URL, 'Download URL'),
                    'iconurl'  => new external_value(PARAM_URL, 'Icon URL'),
                ])
            ),
            'references' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Id of the message'),
                    'subject' => new external_value(PARAM_RAW, 'Subject of the message'),
                    'content' => new external_value(PARAM_RAW, 'Content of the message'),
                    'format' => new external_format_value('Format of the message content'),
                    'time' => new external_value(PARAM_INT, 'Time of the message'),
                    'shorttime' => new external_value(PARAM_RAW, 'Formatted short time'),
                    'fulltime' => new external_value(PARAM_RAW, 'Formatted full time'),
                    'sender' => new external_single_structure([
                        'id' => new external_value(PARAM_INT, 'Id of the user'),
                        'firstname' => new external_value(PARAM_NOTAGS, 'First name of the user'),
                        'lastname' => new external_value(PARAM_NOTAGS, 'Last name of the user'),
                        'fullname' => new external_value(PARAM_NOTAGS, 'Full name of the user'),
                        'pictureurl' => new external_value(PARAM_URL, 'User image URL'),
                        'profileurl' => new external_value(PARAM_URL, 'User profile URL'),
                        'sortorder' => new external_value(PARAM_RAW, 'User sort order'),
                    ]),
                    'attachments' => new external_multiple_structure(
                        new external_single_structure([
                            'filepath' => new external_value(PARAM_PATH, 'File directory'),
                            'filename' => new external_value(PARAM_FILE, 'File name'),
                            'mimetype' => new external_value(PARAM_RAW, 'Mime type'),
                            'filesize' => new external_value(PARAM_INT, 'File size'),
                            'fileurl'  => new external_value(PARAM_URL, 'Download URL'),
                            'iconurl'  => new external_value(PARAM_URL, 'Icon URL'),
                        ])
                    ),
                ])
            ),
            'labels' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Id of the label'),
                    'name' => new external_value(PARAM_RAW, 'Name of the label'),
                    'color' => new external_value(PARAM_ALPHA, 'Color of the label'),
                ])
            ),
            'javascript' => new external_value(PARAM_RAW, 'Required Javascript HTML elements'),
        ]);
    }

    /**
     * Returns the parameter description of the view_message external function.
     *
     * @return external_function_parameters Description of the message identifier.
     */
    public static function view_message_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'ID of the message'),
        ]);
    }

    /**
     * Marks a message as read and triggers the event that records the view.
     *
     * @return null Always null.
     * @throws exception If the message is not accessible to the user.
     */
    public static function view_message() {
        $params = self::validate_call(self::view_message_parameters(), func_get_args());

        $user = self::current_user();

        $message = message::get($params['messageid']);

        if (!$user->can_view_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }

        $message->set_unread($user, false);

        if ($message->draft) {
            event\draft_viewed::create_from_message($message)->trigger();
        } else {
            event\message_viewed::create_from_message($message)->trigger();
        }

        return null;
    }

    /**
     * Returns the result description of the view_message external function.
     *
     * @return null The function returns no value.
     */
    public static function view_message_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the set_unread external function.
     *
     * @return external_function_parameters Description of the message identifier and the new status.
     */
    public static function set_unread_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'ID of the message'),
            'unread' => new external_value(PARAM_BOOL, 'New unread status'),
        ]);
    }

    /**
     * Sets the unread status of a message for the current user.
     *
     * @return null Always null.
     * @throws exception If the message is not accessible to the user.
     */
    public static function set_unread() {
        $params = self::validate_call(self::set_unread_parameters(), func_get_args());

        $user = self::current_user();
        $message = message::get($params['messageid']);

        if (!$user->can_view_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }

        $message->set_unread($user, $params['unread']);

        return null;
    }

    /**
     * Returns the result description of the set_unread external function.
     *
     * @return null The function returns no value.
     */
    public static function set_unread_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the set_starred external function.
     *
     * @return external_function_parameters Description of the message identifier and the new status.
     */
    public static function set_starred_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'ID of the message'),
            'starred' => new external_value(PARAM_BOOL, 'New starred status'),
        ]);
    }

    /**
     * Sets the starred status of a message for the current user.
     *
     * @return null Always null.
     * @throws exception If the message is not accessible to the user.
     */
    public static function set_starred() {
        $params = self::validate_call(self::set_starred_parameters(), func_get_args());

        $user = self::current_user();
        $message = message::get($params['messageid']);

        if (!$user->can_view_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }

        $message->set_starred($user, $params['starred']);

        return null;
    }

    /**
     * Returns the result description of the set_starred external function.
     *
     * @return null The function returns no value.
     */
    public static function set_starred_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the set_deleted external function.
     *
     * @return external_function_parameters Description of the message identifier and the new status.
     */
    public static function set_deleted_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'ID of the message'),
            'deleted' => new external_value(
                PARAM_INT,
                'New deleted status: 0 (not deleted), 1 (deleted), 2 (deleted forever)'
            ),
        ]);
    }

    /**
     * Sets the deleted status of a message for the current user.
     *
     * @return null Always null.
     * @throws \invalid_parameter_exception If the deleted status is not a valid value.
     * @throws exception If the message is not accessible to the user.
     */
    public static function set_deleted() {
        $params = self::validate_call(self::set_deleted_parameters(), func_get_args());

        if (!in_array($params['deleted'], [message::NOT_DELETED, message::DELETED, message::DELETED_FOREVER])) {
            throw new \invalid_parameter_exception('Invalid deleted status');
        }

        $user = self::current_user();
        $message = message::get($params['messageid']);

        $apply = function (message $message) use ($user, $params): void {
            if (!$user->can_view_message($message)) {
                throw new exception('errormessagenotfound', $message->id);
            }

            $previous = $message->deleted($user);
            $message->set_deleted($user, $params['deleted']);

            if ($params['deleted'] == $previous) {
                // Nothing changed, so there is nothing to record.
                return;
            } else if ($params['deleted'] == message::DELETED) {
                event\message_deleted::create_from_message($message)->trigger();
            } else if ($params['deleted'] == message::NOT_DELETED) {
                event\message_restored::create_from_message($message)->trigger();
            } else if ($message->draft) {
                event\draft_deleted::create_from_message($message)->trigger();
            } else {
                event\message_deleted_forever::create_from_message($message)->trigger();
            }
        };

        if ($message->draft) {
            // Another session may be sending it, and deleting a draft deletes the message itself.
            message::with_draft_lock($message->id, $apply);
        } else {
            $apply($message);
        }

        return null;
    }

    /**
     * Returns the result description of the set_deleted external function.
     *
     * @return null The function returns no value.
     */
    public static function set_deleted_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the empty_trash external function.
     *
     * @return external_function_parameters Description of the optional course identifier.
     */
    public static function empty_trash_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'ID of the course', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Deletes forever all the messages in the trash of the current user.
     *
     * @return null Always null.
     * @throws exception If the course is not accessible to the user.
     */
    public static function empty_trash() {
        $params = self::validate_call(self::empty_trash_parameters(), func_get_args());

        $user = self::current_user();

        $course = null;
        if ($params['courseid']) {
            $course = course::get($params['courseid']);
            if (!$user->can_read_mail($course)) {
                throw new exception('errorcoursenotfound', $course->id);
            }
        }

        $search = new message_search($user);
        $search->course = $course;
        $search->deleted = true;
        $batchsize = 100;
        $count = 0;

        do {
            $messages = $search->get(0, $batchsize);
            foreach ($messages as $message) {
                if ($message->draft) {
                    self::delete_trashed_draft($user, $message->id);
                } else {
                    $message->set_deleted($user, message::DELETED_FOREVER);
                }
            }
            $count += count($messages);
        } while (count($messages) >= $batchsize);

        event\trash_emptied::create_from_course($course, $count)->trigger();

        return null;
    }

    /**
     * Deletes forever a draft found in the trash of its author, unless it has left the trash since.
     *
     * Under the lock of the draft, as another session may be sending it: what is deleted then is
     * the author's copy of a sent message, not the message its recipients hold.
     *
     * @param user $user Author of the draft.
     * @param int $messageid ID of the draft.
     */
    private static function delete_trashed_draft(user $user, int $messageid): void {
        try {
            message::with_draft_lock($messageid, function (message $message) use ($user): void {
                if ($message->deleted($user) != message::DELETED) {
                    return;
                }
                $message->set_deleted($user, message::DELETED_FOREVER);
                if ($message->draft) {
                    event\draft_deleted::create_from_message($message)->trigger();
                }
            });
        } catch (exception $e) {
            // Another session deleted it first, which is what was asked for.
            if ($e->errorcode != 'errormessagenotfound') {
                throw $e;
            }
        }
    }

    /**
     * Returns the result description of the empty_trash external function.
     *
     * @return null The function returns no value.
     */
    public static function empty_trash_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the create_label external function.
     *
     * @return external_function_parameters Description of the name, color and messages of the label.
     */
    public static function create_label_parameters() {
        $colors = implode(', ', label::COLORS);
        return new external_function_parameters([
            'name' => new external_value(PARAM_RAW, 'Name of the label'),
            'color' => new external_value(PARAM_ALPHA, "Color of the label. Valid values: $colors", VALUE_DEFAULT, ''),
            'messageids' => new external_multiple_structure(
                new external_value(PARAM_INT),
                'IDs of the messages to which the label will be set',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Creates a label for the current user and assigns it to the given messages.
     *
     * @return int Id of the created label.
     * @throws exception If the name is empty or repeated, or a message is not accessible.
     * @throws \invalid_parameter_exception If the color is not a valid label color.
     */
    public static function create_label() {
        $params = self::validate_call(self::create_label_parameters(), func_get_args());

        $user = self::current_user();

        $normalizedname = label::nromalized_name($params['name']);
        if (strlen($normalizedname) == 0) {
            throw new exception('erroremptylabelname');
        }

        foreach (label::get_by_user($user) as $label) {
            if ($label->name == $normalizedname) {
                throw new exception('errorrepeatedlabelname');
            }
        }

        if ($params['color'] && !in_array($params['color'], label::COLORS)) {
            throw new \invalid_parameter_exception('invalid color: ' . $params['color']);
        }

        $messages = message::get_many($params['messageids']);
        foreach ($messages as $message) {
            if (!$user->can_view_message($message)) {
                throw new exception('errormessagenotfound', $message->id);
            }
        }

        $label = label::create($user, $normalizedname, $params['color']);
        event\label_created::create_from_label($label)->trigger();

        foreach ($messages as $message) {
            $labels = $message->get_labels($user);
            $labels[] = $label;
            $message->set_labels($user, $labels);
            event\message_labels_updated::create_from_message($message)->trigger();
        }

        return $label->id;
    }

    /**
     * Returns the result description of the create_label external function.
     *
     * @return external_value Id of the created label.
     */
    public static function create_label_returns() {
        return new external_value(PARAM_INT, 'ID of the label');
    }

    /**
     * Returns the parameter description of the update_label external function.
     *
     * @return external_function_parameters Description of the label identifier, name and color.
     */
    public static function update_label_parameters() {
        $colors = implode(', ', label::COLORS);
        return new external_function_parameters([
            'labelid' => new external_value(PARAM_INT, 'ID of the label'),
            'name' => new external_value(PARAM_RAW, 'Name of the label'),
            'color' => new external_value(PARAM_ALPHA, "Color of the label: $colors", VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Changes the name and the color of a label of the current user.
     *
     * @return null Always null.
     * @throws exception If the label is not found, or the name is empty or repeated.
     * @throws \invalid_parameter_exception If the color is not a valid label color.
     */
    public static function update_label() {
        $params = self::validate_call(self::update_label_parameters(), func_get_args());

        $user = self::current_user();

        $label = label::get($params['labelid']);
        if ($label->userid != $user->id) {
            throw new exception('errorlabelnotfound', $label->id);
        }

        $normalizedname = label::nromalized_name($params['name']);
        if (strlen($normalizedname) == 0) {
            throw new exception('erroremptylabelname');
        }

        foreach ($label::get_by_user($user) as $userlabel) {
            if ($userlabel->id != $params['labelid'] && $userlabel->name == $normalizedname) {
                throw new exception('errorrepeatedlabelname');
            }
        }

        if ($params['color'] && !in_array($params['color'], label::COLORS)) {
            throw new \invalid_parameter_exception('invalid color: ' . $params['color']);
        }

        $label->update($normalizedname, $params['color']);

        event\label_updated::create_from_label($label)->trigger();

        return null;
    }

    /**
     * Returns the result description of the update_label external function.
     *
     * @return null The function returns no value.
     */
    public static function update_label_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the delete_label external function.
     *
     * @return external_function_parameters Description of the label identifier.
     */
    public static function delete_label_parameters() {
        return new external_function_parameters([
            'labelid' => new external_value(PARAM_INT, 'ID of the label'),
        ]);
    }

    /**
     * Deletes a label of the current user.
     *
     * @return null Always null.
     * @throws exception If the label does not belong to the current user.
     */
    public static function delete_label() {
        $params = self::validate_call(self::delete_label_parameters(), func_get_args());

        $user = self::current_user();

        $label = label::get($params['labelid']);
        if ($label->userid != $user->id) {
            throw new exception('errorlabelnotfound', $label->id);
        }

        $label->delete();

        event\label_deleted::create_from_label($label)->trigger();

        return null;
    }

    /**
     * Returns the result description of the delete_label external function.
     *
     * @return null The function returns no value.
     */
    public static function delete_label_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the set_labels external function.
     *
     * @return external_function_parameters Description of the message and label identifiers.
     */
    public static function set_labels_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'ID of the message'),
            'labelids' => new external_multiple_structure(
                new external_value(
                    PARAM_INT,
                    'ID of a label'
                ),
            ),
        ]);
    }

    /**
     * Replaces the labels that the current user has assigned to a message.
     *
     * @return null Always null.
     * @throws exception If the message or one of the labels is not accessible to the user.
     */
    public static function set_labels() {
        $params = self::validate_call(self::set_labels_parameters(), func_get_args());

        $user = self::current_user();
        $message = message::get($params['messageid']);

        if (!$user->can_view_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }

        $labels = label::get_many($params['labelids']);
        foreach ($params['labelids'] as $id) {
            if (!isset($labels[$id]) || $labels[$id]->userid != $user->id) {
                throw new exception('errorlabelnotfound', $id);
            }
        }

        $message->set_labels($user, $labels);

        event\message_labels_updated::create_from_message($message)->trigger();

        return null;
    }

    /**
     * Returns the result description of the set_labels external function.
     *
     * @return null The function returns no value.
     */
    public static function set_labels_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the get_roles external function.
     *
     * @return external_function_parameters Description of the course identifier.
     */
    public static function get_roles_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'ID of the course'),
        ]);
    }

    /**
     * Returns the roles of a course that the current user is allowed to view.
     *
     * @return array Identifier and name of each viewable role.
     * @throws exception If the course is not accessible to the user.
     */
    public static function get_roles() {
        $params = self::validate_call(self::get_roles_parameters(), func_get_args());

        $user = self::current_user();
        $course = course::get($params['courseid']);

        if (!$user->can_use_mail($course)) {
            throw new exception('errorcoursenotfound', $course->id);
        }

        $result = [];
        foreach ($course->get_viewable_roles($user) as $id => $name) {
            $result[] = ['id' => $id, 'name' => $name];
        }
        return $result;
    }

    /**
     * Returns the structure of the roles returned by the get_roles external function.
     *
     * @return external_multiple_structure Structure of the returned roles.
     */
    public static function get_roles_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'ID of the role'),
                'name' => new external_value(PARAM_RAW, 'Name of the role'),
            ])
        );
    }

    /**
     * Returns the parameter description of the get_groups external function.
     *
     * @return external_function_parameters Description of the course identifier.
     */
    public static function get_groups_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'ID of the course'),
        ]);
    }

    /**
     * Returns the groups of a course that the current user is allowed to view.
     *
     * @return array Identifier and name of each viewable group.
     * @throws exception If the course is not accessible to the user.
     */
    public static function get_groups() {
        $params = self::validate_call(self::get_groups_parameters(), func_get_args());

        $user = self::current_user();
        $course = course::get($params['courseid']);

        if (!$user->can_use_mail($course)) {
            throw new exception('errorcoursenotfound', $course->id);
        }

        $result = [];
        foreach ($course->get_viewable_groups($user) as $id => $name) {
            $result[] = ['id' => $id, 'name' => $name];
        }
        return $result;
    }

    /**
     * Returns the structure of the groups returned by the get_groups external function.
     *
     * @return external_multiple_structure Structure of the returned groups.
     */
    public static function get_groups_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'ID of the group'),
                'name' => new external_value(PARAM_RAW, 'Name of the group'),
            ])
        );
    }

    /**
     * Returns the parameter description of the search_users external function.
     *
     * @return external_function_parameters Description of the search query and the pagination.
     */
    public static function search_users_parameters() {
        return new external_function_parameters([
            'query' => new external_single_structure([
                'courseid' => new external_value(
                    PARAM_INT,
                    'Search messages in this course',
                    VALUE_REQUIRED,
                ),
                'roleid' => new external_value(
                    PARAM_INT,
                    'Search users with this role',
                    VALUE_DEFAULT,
                    0
                ),
                'groupid' => new external_value(
                    PARAM_INT,
                    'Search users in this group',
                    VALUE_DEFAULT,
                    0
                ),
                'fullname' => new external_value(
                    PARAM_RAW,
                    'Search users with a full name that contains this text',
                    VALUE_DEFAULT,
                    ''
                ),
                'include' => new external_multiple_structure(
                    new external_value(PARAM_INT),
                    'Search users with one of these IDs.',
                    VALUE_DEFAULT,
                    []
                ),
            ]),
            'offset' => new external_value(
                PARAM_INT,
                'Skip this number of messages',
                VALUE_DEFAULT,
                0
            ),
            'limit' => new external_value(
                PARAM_INT,
                'Maximum number of messages',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Searches users that can exchange messages with the current user in a course.
     *
     * Group 0 is accepted from a user who cannot see every group: the search is limited to who
     * they can reach, which without a group is whoever sees every group. A role the user cannot
     * view lists nobody, as the filter would otherwise tell who holds it.
     *
     * @return array Data of the found users.
     * @throws exception If the course or the group is not accessible to the user.
     */
    public static function search_users() {
        $params = self::validate_call(self::search_users_parameters(), func_get_args());

        $user = self::current_user();
        $course = course::get($params['query']['courseid']);
        if (!$user->can_use_mail($course)) {
            throw new exception('errorcoursenotfound', $course->id);
        }

        $search = new user_search($user, $course);
        $search->listing = true;

        if ($params['query']['roleid']) {
            $search->roleid = $params['query']['roleid'];
        }

        if ($params['query']['groupid']) {
            $search->groupid = $params['query']['groupid'];
        }

        if (\core_text::strlen($params['query']['fullname'])) {
            $search->fullname = $params['query']['fullname'];
        }

        if ($params['query']['include']) {
            $search->include = $params['query']['include'];
        }

        if ($search->groupid && !$user->can_view_group($search->course, $search->groupid)) {
            throw new exception('errorgroupnotfound');
        }

        if ($search->roleid && !array_key_exists($search->roleid, $course->get_viewable_roles($user))) {
            return [];
        }

        $users = $search->get($params['offset'], $params['limit']);

        return self::search_users_response($course, $users);
    }

    /**
     * Converts users to the response format of the user search function.
     *
     * @param course $course Course in which the users were searched.
     * @param user[] $users Users to convert.
     * @return array Data of the users, ready to be returned by an external function.
     */
    public static function search_users_response(course $course, array $users) {
        $result = [];
        $override = has_capability('moodle/site:viewfullnames', $course->get_context());

        foreach ($users as $user) {
            $result[] = [
                'id' => $user->id,
                'firstname' => $user->firstname,
                'lastname' => $user->lastname,
                'fullname' => $user->fullname($override),
                'pictureurl' => $user->picture_url(),
                'profileurl' => $user->profile_url($course),
                'sortorder' => $user->sortorder(),
            ];
        }

        return $result;
    }

    /**
     * Returns the structure of the users returned by the search_users external function.
     *
     * @return external_multiple_structure Structure of the returned users.
     */
    public static function search_users_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Id of the user'),
                'firstname' => new external_value(PARAM_NOTAGS, 'First name of the user'),
                'lastname' => new external_value(PARAM_NOTAGS, 'Last name of the user'),
                'fullname' => new external_value(PARAM_NOTAGS, 'Full name of the user'),
                'pictureurl' => new external_value(PARAM_URL, 'User image URL'),
                'profileurl' => new external_value(PARAM_URL, 'User profile URL'),
                'sortorder' => new external_value(PARAM_RAW, 'User sort order'),
            ])
        );
    }

    /**
     * Returns the parameter description of the get_message_form external function.
     *
     * @return external_function_parameters Description of the message identifier.
     */
    public static function get_message_form_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'Id of the message'),
        ]);
    }

    /**
     * Renders the editor and the file manager used to compose a draft message.
     *
     * @return array HTML fragments and Javascript required by the message form.
     * @throws exception If the message cannot be edited by the current user.
     */
    public static function get_message_form() {
        global $CFG, $OUTPUT, $PAGE;

        require_once("$CFG->libdir/form/editor.php");
        require_once("$CFG->libdir/form/filemanager.php");

        $params = self::validate_call(self::get_message_form_parameters(), func_get_args());

        $user = self::current_user();
        $message = message::get($params['messageid']);
        if (!$user->can_edit_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }
        $options = message_data::file_options();
        $data = message_data::draft($message);
        if ($data->format != FORMAT_HTML) {
            $data->content = format_text($data->content, $data->format, ['filter' => false, 'para' => false]);
            $data->format = FORMAT_HTML;
        }

        $originaltexteditors = $CFG->texteditors;
        $CFG->texteditors = implode(',', settings::text_editors());

        $PAGE->set_url(new \moodle_url('/local/mail/view.php', ['t' => 'drafts', 'm' => $message->id]));
        $PAGE->set_context(\context_system::instance());
        $options['autosave'] = false;
        $attributes = ['id' => 'local-mail-compose-editor-' . $message->id];
        $editor = new \MoodleQuickForm_editor('content', null, $attributes, $options);
        $editor->setValue(['text' => $data->content, 'format' => $data->format, 'itemid' => $data->draftitemid]);
        $attributes = ['id' => 'local-mail-compose-filemanager-' . $message->id];
        $filemanager = new \MoodleQuickForm_filemanager('attachments', null, $attributes, $options);
        $filemanager->setValue($data->draftitemid);

        $PAGE->initialise_theme_and_output();
        $OUTPUT->header(); // Hack alert: Forcing bootstrap_renderer to initiate moodle page.
        $PAGE->start_collecting_javascript_requirements();
        $editorhtml = $editor->toHtml();
        $filemanagerhtml = $filemanager->toHtml();
        $javascript = $PAGE->requires->get_end_code();
        $PAGE->end_collecting_javascript_requirements();

        $CFG->texteditors = $originaltexteditors;

        return [
            'draftitemid' => $data->draftitemid,
            'editorhtml' => $editorhtml,
            'filemanagerhtml' => $filemanagerhtml,
            'javascript' => $javascript,
        ];
    }

    /**
     * Returns the structure of the form returned by the get_message_form external function.
     *
     * @return external_single_structure Structure of the returned HTML fragments.
     */
    public static function get_message_form_returns() {
        return new external_single_structure([
            'draftitemid' => new external_value(PARAM_INT, 'Id of the file draft item.'),
            'editorhtml' => new external_value(PARAM_RAW, 'HTML fragment of the editor'),
            'filemanagerhtml' => new external_value(PARAM_RAW, 'HTML fragment of the file manager'),
            'javascript' => new external_value(PARAM_RAW, 'Required Javascript HTML elements'),
        ]);
    }

    /**
     * Returns the parameter description of the create_message external function.
     *
     * @return external_function_parameters Description of the course identifier.
     */
    public static function create_message_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'ID of the course'),
        ]);
    }

    /**
     * Creates an empty draft message in a course.
     *
     * @return int Id of the created message.
     * @throws exception If the course is not accessible to the user.
     */
    public static function create_message() {
        $params = self::validate_call(self::create_message_parameters(), func_get_args());

        $user = self::current_user();
        $course = course::get($params['courseid']);
        if (!$user->can_use_mail($course)) {
            throw new exception('errorcoursenotfound', $course->id);
        }

        $data = message_data::new($course, $user);
        $message = message::create($data);

        event\draft_created::create_from_message($message)->trigger();

        return $message->id;
    }

    /**
     * Returns the result description of the create_message external function.
     *
     * @return external_value Id of the created message.
     */
    public static function create_message_returns() {
        return new external_value(PARAM_INT, 'Id of the created message');
    }

    /**
     * Returns the parameter description of the reply_message external function.
     *
     * @return external_function_parameters Description of the message identifier and the reply mode.
     */
    public static function reply_message_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'Id of the message to reply.'),
            'all' => new external_value(PARAM_BOOL, 'Reply to all users.'),
        ]);
    }

    /**
     * Creates a draft message that replies to an existing message.
     *
     * @return int Id of the created message.
     * @throws exception If the replied message is not accessible to the user or is a draft.
     * @throws exception If the user cannot write mail in its course.
     */
    public static function reply_message() {
        $params = self::validate_call(self::reply_message_parameters(), func_get_args());

        $user = self::current_user();
        $message = message::get($params['messageid']);
        if (!$user->can_view_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }
        // The sender can view their own unsent draft, but it is not mail anyone received: a
        // reply or a forward would hand its content to new recipients as a sent reference.
        if ($message->draft) {
            throw new exception('errormessagenotfound', $message->id);
        }
        // Viewing the message needs read access only; the draft created here needs write access,
        // which a frozen course denies.
        if (!$user->can_use_mail($message->course)) {
            throw new exception('errorcoursenotfound', $message->course->id);
        }

        $data = message_data::reply($message, $user, $params['all']);
        $message = message::create($data);
        return $message->id;
    }

    /**
     * Returns the result description of the reply_message external function.
     *
     * @return external_value Id of the created message.
     */
    public static function reply_message_returns() {
        return new external_value(PARAM_INT, 'Id of the created message');
    }

    /**
     * Returns the parameter description of the forward_message external function.
     *
     * @return external_function_parameters Description of the message identifier.
     */
    public static function forward_message_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'Id of the message to reply.'),
        ]);
    }

    /**
     * Creates a draft message that forwards an existing message.
     *
     * @return int Id of the created message.
     * @throws exception If the forwarded message is not accessible to the user or is a draft.
     * @throws exception If the user cannot write mail in its course.
     */
    public static function forward_message() {
        $params = self::validate_call(self::forward_message_parameters(), func_get_args());

        $user = self::current_user();
        $message = message::get($params['messageid']);
        if (!$user->can_view_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }
        // The sender can view their own unsent draft, but it is not mail anyone received: a
        // reply or a forward would hand its content to new recipients as a sent reference.
        if ($message->draft) {
            throw new exception('errormessagenotfound', $message->id);
        }
        // Viewing the message needs read access only; the draft created here needs write access,
        // which a frozen course denies.
        if (!$user->can_use_mail($message->course)) {
            throw new exception('errorcoursenotfound', $message->course->id);
        }

        $data = message_data::forward($message, $user);
        $message = message::create($data);
        return $message->id;
    }

    /**
     * Returns the result description of the forward_message external function.
     *
     * @return external_value Id of the created message.
     */
    public static function forward_message_returns() {
        return new external_value(PARAM_INT, 'Id of the created message');
    }

    /**
     * Returns the parameter description of the update_message external function.
     *
     * @return external_function_parameters Description of the message identifier and its new content.
     */
    public static function update_message_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'Id of the message'),
            'data' => new external_single_structure([
                'courseid' => new external_value(PARAM_INT, 'Id of the course'),
                'to' => new external_multiple_structure(
                    new external_value(PARAM_INT),
                    'Ids of TO recipients.',
                    VALUE_DEFAULT,
                    [],
                ),
                'cc' => new external_multiple_structure(
                    new external_value(PARAM_INT),
                    'Ids of CC recipients.',
                    VALUE_DEFAULT,
                    [],
                ),
                'bcc' => new external_multiple_structure(
                    new external_value(PARAM_INT),
                    'Ids of BCC recipients.',
                    VALUE_DEFAULT,
                    [],
                ),
                'subject' => new external_value(PARAM_RAW, 'Subject of the message'),
                'content' => new external_value(PARAM_RAW, 'Content of the message'),
                'format' => new external_format_value('Format of the message'),
                'draftitemid' => new external_value(PARAM_INT, 'Id of the file draft item.'),
            ]),
        ]);
    }

    /**
     * Updates the course, recipients, subject and content of a draft message.
     *
     * @return null Always null.
     * @throws exception If the message cannot be edited or the course is not accessible.
     */
    public static function update_message() {
        $params = self::validate_call(self::update_message_parameters(), func_get_args());

        $user = self::current_user();

        // The whole decision under the lock: the draft may be open in another session, which can
        // send it between the moment it is read here and the moment it is written.
        message::with_draft_lock($params['messageid'], function (message $message) use ($user, $params): void {
            if (!$user->can_edit_message($message)) {
                throw new exception('errormessagenotfound', $message->id);
            }

            $course = course::get($params['data']['courseid']);
            if (!$user->can_use_mail($course)) {
                throw new exception('errorcoursenotfound', $course->id);
            }

            $data = message_data::new($course, $user);
            $data->subject = $params['data']['subject'];
            $data->content = $params['data']['content'];
            $data->format = $params['data']['format'];
            $data->draftitemid = $params['data']['draftitemid'];
            // A draft hands back the name and picture of every recipient it holds, so a user added
            // now must be one the sender may mail in the course. Users already on the draft stay
            // even if they are no longer reachable: update() drops every recipient missing from
            // the payload, and an autosave must not do that silently. Sending checks them all.
            $currentids = array_column($message->recipients(), 'id');
            $newids = array_values(array_diff(
                array_map('intval', array_merge($params['data']['to'], $params['data']['cc'], $params['data']['bcc'])),
                array_map('intval', $currentids),
            ));
            if (count(local\sender::reachable_ids($user, $course, $newids)) != count(array_unique($newids))) {
                throw new exception('errorinvalidrecipients');
            }
            foreach (['to', 'cc', 'bcc'] as $rolename) {
                if ($params['data'][$rolename]) {
                    $data->$rolename = user::get_many($params['data'][$rolename]);
                }
            }
            $message->update($data);

            event\draft_updated::create_from_message($message)->trigger();
        });

        return null;
    }

    /**
     * Returns the result description of the update_message external function.
     *
     * @return null The function returns no value.
     */
    public static function update_message_returns() {
        return null;
    }

    /**
     * Returns the parameter description of the send_message external function.
     *
     * @return external_function_parameters Description of the message identifier.
     */
    public static function send_message_parameters() {
        return new external_function_parameters([
            'messageid' => new external_value(PARAM_INT, 'Id of the message', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Sends a draft message and notifies each one of its recipients.
     *
     * @return null Always null.
     * @throws exception If the message cannot be edited, its subject is empty or its recipients are invalid.
     */
    public static function send_message() {
        $params = self::validate_call(self::send_message_parameters(), func_get_args());

        $user = self::current_user();

        $message = message::get($params['messageid']);
        if (!$user->can_edit_message($message)) {
            throw new exception('errormessagenotfound', $message->id);
        }

        local\sender::send($user, $message);

        return null;
    }

    /**
     * Returns the result description of the send_message external function.
     *
     * @return null The function returns no value.
     */
    public static function send_message_returns() {
        return null;
    }

    /**
     * Validates user and parameters.
     *
     * @param external_function_parameters $description Description of function parameters.
     * @param array $args Argument list of function obtanied by calling func_get_args().
     * @return mixed[] Validated parameters.
     */
    private static function validate_call(external_function_parameters $description, array $args): array {
        self::validate_context(\context_system::instance());
        if (!settings::is_installed()) {
            throw new exception('errorpluginnotinstalled');
        }
        $keys = array_slice(array_keys($description->keys), 0, count($args));
        $values = array_slice($args, 0, count($description->keys));
        $params = array_combine($keys, $values);
        return self::validate_parameters($description, $params);
    }

    /**
     * Returns the user the call acts for.
     *
     * validate_call() lets a guest and a user with a pending action (a password change, a
     * policy to accept) through, since validate_context() accepts them, and user::current()
     * returns null for both; every function that acts on a mailbox reads the user here, so
     * such a caller gets a login error instead of a TypeError on a null user.
     *
     * @return user The logged-in user.
     * @throws \require_login_exception If the caller is a guest, not logged in, or has a pending action.
     */
    private static function current_user(): user {
        $user = user::current();
        if (!$user) {
            throw new \require_login_exception('Mail requires a logged-in user who is not a guest');
        }
        return $user;
    }
}
