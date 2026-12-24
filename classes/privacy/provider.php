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
 * SPDX-FileCopyrightText: 2025 Albert Gasset <albertgasset@fsfe.org>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_mail\label;
use local_mail\message;
use local_mail\user;
use local_mail\output\strings;

/**
 * Implementation of the privacy subsystem plugin provider for local mail.
 *
 * @package    local_mail
 * @copyright  2025 Albert Gasset
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describes the personal data stored by the plugin.
     *
     * @param collection $collection Collection of metadata items to add the descriptions to.
     * @return collection The collection with the metadata of the plugin added.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_mail_labels', [
            'userid' => 'privacy:metadata:local_mail_labels:userid',
            'name' => 'privacy:metadata:local_mail_labels:name',
            'color' => 'privacy:metadata:local_mail_labels:color',
        ], 'privacy:metadata:local_mail_labels');

        $collection->add_database_table('local_mail_messages', [
            'courseid' => 'privacy:metadata:local_mail_messages:courseid',
            'subject' => 'privacy:metadata:local_mail_messages:subject',
            'content' => 'privacy:metadata:local_mail_messages:content',
            'format' => 'privacy:metadata:local_mail_messages:format',
            'attachments' => 'privacy:metadata:local_mail_messages:attachments',
            'draft' => 'privacy:metadata:local_mail_messages:draft',
            'time' => 'privacy:metadata:local_mail_messages:time',
            'normalizedsubject' => 'privacy:metadata:local_mail_messages:normalizedsubject',
            'normalizedcontent' => 'privacy:metadata:local_mail_messages:normalizedcontent',
            'component' => 'privacy:metadata:local_mail_messages:component',
        ], 'privacy:metadata:local_mail_messages');

        $collection->add_database_table('local_mail_message_labels', [
            'messageid' => 'privacy:metadata:local_mail_message_labels:messageid',
            'courseid' => 'privacy:metadata:local_mail_message_labels:courseid',
            'draft' => 'privacy:metadata:local_mail_message_labels:draft',
            'time' => 'privacy:metadata:local_mail_message_labels:time',
            'labelid' => 'privacy:metadata:local_mail_message_labels:labelid',
            'role' => 'privacy:metadata:local_mail_message_labels:role',
            'unread' => 'privacy:metadata:local_mail_message_labels:unread',
            'starred' => 'privacy:metadata:local_mail_message_labels:starred',
            'deleted' => 'privacy:metadata:local_mail_message_labels:deleted',
        ], 'privacy:metadata:local_mail_message_labels');

        $collection->add_database_table('local_mail_message_refs', [
            'messageid' => 'privacy:metadata:local_mail_message_refs:messageid',
            'reference' => 'privacy:metadata:local_mail_message_refs:reference',
        ], 'privacy:metadata:local_mail_message_refs');

        $collection->add_database_table('local_mail_message_users', [
            'messageid' => 'privacy:metadata:local_mail_message_users:messageid',
            'courseid' => 'privacy:metadata:local_mail_message_users:courseid',
            'draft' => 'privacy:metadata:local_mail_message_users:draft',
            'time' => 'privacy:metadata:local_mail_message_users:time',
            'userid' => 'privacy:metadata:local_mail_message_users:userid',
            'role' => 'privacy:metadata:local_mail_message_users:role',
            'unread' => 'privacy:metadata:local_mail_message_users:unread',
            'starred' => 'privacy:metadata:local_mail_message_users:starred',
            'deleted' => 'privacy:metadata:local_mail_message_users:deleted',
            'category' => 'privacy:metadata:local_mail_message_users:category',
            'timedeleted' => 'privacy:metadata:local_mail_message_users:timedeleted',
        ], 'privacy:metadata:local_mail_message_users');

        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');

        $collection->add_user_preference('local_mail_mailsperpage', 'privacy:metadata:preference:local_mail_mailsperpage');
        $collection->add_user_preference('local_mail_markasread', 'privacy:metadata:preference:local_mail_markasread');

        // The preferences dialog also writes message_provider_local_mail_mail_enabled, the
        // processors of the "mail" message provider. It is core's notification preference for
        // that provider, the one core's notification preferences page writes, and core_message
        // declares and exports every message_provider_* preference, so it is not repeated here.

        return $collection;
    }

    /**
     * Returns the contexts of the courses with messages of the user, and the user context if it has labels.
     *
     * A course counts while the user has any row in it other than the sender's row of a message
     * whose content was erased, which is kept by design ({@see self::delete_data_for_user()}).
     * That includes messages the user received and deleted forever, and other users' drafts that
     * name the user: neither is exported, as the user can no longer read the first and never
     * received the second, but both hold the user's id and are deleted.
     *
     * @param int $userid ID of the user to search data for.
     * @return contextlist List of contexts that contain data of the user.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();

        if ($DB->record_exists('local_mail_labels', ['userid' => $userid])) {
            $contextlist->add_user_context($userid);
        }

        $sql = 'SELECT DISTINCT ctx.id'
            . ' FROM {local_mail_message_users} mu'
            . ' JOIN {context} ctx ON ctx.instanceid = mu.courseid'
            . ' WHERE ctx.contextlevel = :contextlevel'
            . ' AND mu.userid = :userid'
            . ' AND (mu.role <> :rolefrom OR mu.deleted <> :deletedcontent)';
        $params = [
            'contextlevel' => CONTEXT_COURSE,
            'userid' => $userid,
            'rolefrom' => message::ROLE_FROM,
            'deletedcontent' => message::DELETED_CONTENT,
        ];

        $contextlist->add_from_sql($sql, $params);

        return $contextlist;
    }

    /**
     * Adds the users that have messages in the course of the given context to the user list,
     * or the owner of a user context when they have labels.
     *
     * Labels live in their owner's user context, as {@see self::get_contexts_for_userid()}
     * reports them, so the user list of that context must name the owner too, or a deletion
     * driven by user lists never reaches them.
     *
     * @param userlist $userlist List of users, with the context to search in.
     */
    public static function get_users_in_context(userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();

        if ($context->contextlevel == CONTEXT_USER) {
            $sql = 'SELECT userid FROM {local_mail_labels} WHERE userid = :userid';
            $userlist->add_from_sql('userid', $sql, ['userid' => $context->instanceid]);
            return;
        }

        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }

        // The same rows as get_contexts_for_userid() counts.
        $sql = 'SELECT DISTINCT mu.userid'
            . ' FROM {local_mail_message_users} mu'
            . ' WHERE mu.courseid = :courseid'
            . ' AND (mu.role <> :rolefrom OR mu.deleted <> :deletedcontent)';
        $params = [
            'courseid' => $context->instanceid,
            'rolefrom' => message::ROLE_FROM,
            'deletedcontent' => message::DELETED_CONTENT,
        ];

        $userlist->add_from_sql('userid', $sql, $params);
    }

    /**
     * Exports the labels and the messages of the user for the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts to export data for, with the user they belong to.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $user = new user($contextlist->get_user());

        // Labels.
        $context = \context_user::instance($user->id);
        foreach (label::get_by_user($user) as $label) {
            $subcontext = [strings::get('pluginname'), strings::get('labels'), $label->id];
            $data = [
                'name' => $label->name,
                'color' => self::color_name($label->color),
            ];
            writer::with_context($context)->export_data($subcontext, (object) $data);
        }

        // Messages.
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE || $context->instanceid == SITEID) {
                continue;
            }
            $writer = writer::with_context($context);
            foreach (self::iterate_messages($user, $context->instanceid) as $message) {
                $subcontext = [strings::get('pluginname'), strings::get('messages'), $message->id];
                $content = $writer->rewrite_pluginfile_urls($subcontext, 'local_mail', 'message', $message->id, $message->content);
                $content = format_text($content, $message->format, ['context' => $context, 'filter' => true, 'para' => false]);
                $sender = $message->sender();
                $data = [
                    'subject' => $message->subject,
                    'content' => $content,
                    'draft' => transform::yesno($message->draft),
                    'time' => transform::datetime($message->time),
                    'from' => $sender->fullname(),
                ];
                // The sender of a generated message did not choose who got it, and Moodle may hide them
                // from the sender: the graders of a submission. message_localmail leaves the sender no copy.
                $hiderecipients = $message->component !== null && $user->id == $sender->id;
                foreach ($hiderecipients ? [] : $message->recipients() as $recipient) {
                    $role = $message->role($recipient);
                    $rolename = message::role_names()[$role];
                    if ($role == message::ROLE_BCC && $user->id != $recipient->id && $user->id != $sender->id) {
                        continue;
                    }
                    $data[$rolename][] = $recipient->fullname();
                }
                foreach ($message->get_references() as $reference) {
                    $data['references'][] = $reference->id;
                }
                $data['unread'] = transform::yesno($message->unread($user));
                $data['starred'] = transform::yesno($message->starred($user));
                $data['deleted'] = transform::yesno($message->deleted($user));
                foreach ($message->get_labels($user) as $label) {
                    $data['labels'][] = $label->name;
                }
                $writer->export_data($subcontext, (object) $data);
                $writer->export_area_files($subcontext, 'local_mail', 'message', $message->id);
            }
        }
    }

    /**
     * Exports the messages per page and mark as read preferences of the user.
     *
     * @param int $userid ID of the user to export the preferences of.
     */
    public static function export_user_preferences(int $userid): void {
        $perpage = get_user_preferences('local_mail_mailsperpage', null, $userid);
        if ($perpage !== null) {
            writer::export_user_preference(
                'local_mail',
                'local_mail_mailsperpage',
                $perpage,
                strings::get('privacy:metadata:preference:local_mail_mailsperpage'),
            );
        }

        $markasread = get_user_preferences('local_mail_markasread', null, $userid);
        if ($markasread !== null) {
            writer::export_user_preference(
                'local_mail',
                'local_mail_markasread',
                transform::yesno($markasread),
                strings::get('privacy:metadata:preference:local_mail_markasread'),
            );
        }
    }

    /**
     * Deletes the messages of all the users of a course, or the labels of the owner of a user
     * context, ignoring any other context level.
     *
     * @param \context $context Context to delete the data of.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context->contextlevel == CONTEXT_COURSE) {
            message::delete_course_data($context->get_course_context());
        } else if ($context->contextlevel == CONTEXT_USER) {
            foreach (label::get_by_user(user::get($context->instanceid)) as $label) {
                $label->delete();
            }
        }
    }

    /**
     * Deletes the labels of the user in its user context and its messages in the approved course contexts.
     *
     * Messages sent by the user keep their metadata, but their content is erased for all the recipients.
     * The user is removed from every other message of the course: the ones they received, whatever
     * their deleted state, and other users' drafts that name them ({@see message::delete_recipient_rows()}).
     *
     * @param approved_contextlist $contextlist Approved contexts to delete data in, with the user they belong to.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $user = new user($contextlist->get_user());
        foreach ($contextlist->get_contexts() as $context) {
            // The labels are deleted only from their owner's own context: an approved list may
            // name another user's context, and that one holds none of this user's data.
            if ($context->contextlevel == CONTEXT_USER && $context->instanceid == $user->id) {
                foreach (label::get_by_user($user) as $label) {
                    $label->delete();
                }
            } else if ($context->contextlevel == CONTEXT_COURSE) {
                foreach (self::iterate_messages($user, $context->instanceid) as $message) {
                    if ($message->role($user) == message::ROLE_FROM) {
                        $message->set_deleted($user, $message::DELETED_CONTENT);
                    }
                }
                // After the loop, which reads these rows through an open recordset.
                message::delete_recipient_rows($user->id, $context->instanceid);
            }
        }
    }

    /**
     * Deletes the data of each approved user in the context of the user list.
     *
     * @param approved_userlist $userlist Approved users to delete data of, with the context they belong to.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        foreach ($userlist->get_users() as $user) {
            $contextid = $userlist->get_context()->id;
            self::delete_data_for_user(new approved_contextlist($user, 'local_mail', [$contextid]));
        }
    }

    /**
     * Returns the name of a label colour, as the label form shows it.
     *
     * @param string $color One of label::COLORS, or empty for a label without colour.
     * @return string The localised name, or empty for no colour.
     */
    private static function color_name(string $color): string {
        return match ($color) {
            'blue' => get_string('colorblue', 'local_mail'),
            'cyan' => get_string('colorcyan', 'local_mail'),
            'gray' => get_string('colorgray', 'local_mail'),
            'green' => get_string('colorgreen', 'local_mail'),
            'indigo' => get_string('colorindigo', 'local_mail'),
            'orange' => get_string('colororange', 'local_mail'),
            'pink' => get_string('colorpink', 'local_mail'),
            'purple' => get_string('colorpurple', 'local_mail'),
            'red' => get_string('colorred', 'local_mail'),
            'teal' => get_string('colorteal', 'local_mail'),
            'yellow' => get_string('coloryellow', 'local_mail'),
            default => '',
        };
    }

    /**
     * Iterates over the messages of a user in a course, fetching them in batches of one hundred.
     *
     * Drafts of other users are skipped, as are messages whose content has been erased. Messages
     * deleted forever are kept only when the user is their sender, so that their content can still
     * be erased on request.
     *
     * @param user $user User to get the messages of.
     * @param int $courseid ID of the course to get the messages from.
     * @return \Traversable Generator that yields message instances.
     */
    private static function iterate_messages(user $user, int $courseid): \Traversable {
        global $DB;

        $sql = 'SELECT messageid'
        . ' FROM {local_mail_message_users}'
        . ' WHERE userid = :userid'
        . ' AND courseid = :courseid'
        . ' AND (draft = 0 OR role = :rolefrom1)'
        . ' AND (deleted IN (:notdeleted, :deleted) OR role = :rolefrom2 AND deleted = :deletedforever)';
        $params = [
            'userid' => $user->id,
            'courseid' => $courseid,
            'rolefrom1' => message::ROLE_FROM,
            'rolefrom2' => message::ROLE_FROM,
            'notdeleted' => message::NOT_DELETED,
            'deleted' => message::DELETED,
            'deletedforever' => message::DELETED_FOREVER,
        ];

        $rs = $DB->get_recordset_sql($sql, $params);

        try {
            while ($rs->valid()) {
                $ids = [];
                while ($rs->valid() && count($ids) < 100) {
                    $ids[] = $rs->key();
                    $rs->next();
                }
                yield from message::get_many($ids);
            }
        } finally {
            $rs->close();
        }
    }
}
