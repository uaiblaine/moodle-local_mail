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
 * SPDX-FileCopyrightText: 2014 Marc Català <reskit@gmail.com>
 * SPDX-FileCopyrightText: 2023-2024 Proyecto UNIMOODLE <direccion.area.estrategia.digital@uva.es>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

 namespace local_mail;

/**
 * Event observer for local_mail.
 *
 * @package    local_mail
 * @copyright  2014-2024 Marc Català, Proyecto UNIMOODLE
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Triggered via course_deleted event.
     *
     * @param \core\event\course_deleted $event The course deletion event.
     */
    public static function course_deleted(\core\event\course_deleted $event) {
        message::delete_course_data($event->get_context());
    }

    /**
     * Triggered via course_content_deleted event: a course was emptied but not deleted.
     *
     * The mail of the course stays, without the attachments core has just deleted
     * ({@see message::clear_lost_attachments()}). When the course itself is being deleted, the
     * event comes before course_deleted, which removes everything.
     *
     * @param \core\event\course_content_deleted $event The course content deletion event.
     */
    public static function course_content_deleted(\core\event\course_content_deleted $event) {
        message::clear_lost_attachments($event->get_context());
    }

    /**
     * Triggered via user_deleted event: removes what belonged to the user alone.
     *
     * Their drafts, their labels, and their place in every message they did not send
     * ({@see message::delete_recipient_rows()}). The messages they sent stay, signed by a
     * deleted user, as core keeps a deleted user's posts, for as long as a recipient holds them
     * ({@see message::release_sent_messages()}). An erasure request through the privacy API
     * erases those too.
     *
     * @param \core\event\user_deleted $event The user deletion event.
     */
    public static function user_deleted(\core\event\user_deleted $event) {
        global $DB;

        $user = user::get((int) $event->objectid);

        // One transaction, so a failure part-way leaves none of the user's mail behind half-erased.
        $transaction = $DB->start_delegated_transaction();
        try {
            message::delete_recipient_rows($user->id);
            message::release_sent_messages($user->id);

            foreach (label::get_by_user($user) as $label) {
                $label->delete();
            }

            $transaction->allow_commit();
        } catch (\Throwable $e) {
            /*
             * Core's event manager swallows what an observer throws and the deletion of the user
             * goes on, so a transaction left open here would silently discard whatever the same
             * process writes next. Nothing retries this clean-up either, so it is logged where a
             * production site keeps it, which debugging() does not.
             */
            // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative
            error_log('local_mail: the mail of the deleted user ' . $user->id . ' was not removed: ' . $e->getMessage());
            $transaction->rollback($e);
        }

        /*
         * The drafts last, by id and through purge(): it needs no course, so a draft whose course
         * is gone goes too, and it deletes files, which no rollback of the above would bring back.
         */
        $select = 'userid = :userid AND role = :role AND draft = 1';
        $params = ['userid' => $user->id, 'role' => message::ROLE_FROM];
        $draftids = $DB->get_fieldset_select('local_mail_message_users', 'messageid', $select, $params);
        foreach (array_chunk($draftids, 100) as $ids) {
            message::purge($ids);
        }
    }
}
