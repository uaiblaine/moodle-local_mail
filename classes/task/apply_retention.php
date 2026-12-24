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

use local_mail\event\retention_applied;
use local_mail\local\retention;
use local_mail\message;
use local_mail\output\strings;
use local_mail\user;

/**
 * Scheduled task that applies the retention policy.
 *
 * Moves generated mail to the trash once it is old enough, and takes mail out of the
 * trash once it has been there long enough. It never removes a row or a file: those are
 * separate work, and everything this task does is still reversible from the trash until
 * the second stage runs.
 *
 * @package    local_mail
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class apply_retention extends \core\task\scheduled_task {
    /** Rows fetched per query. Each one costs a transaction of its own, see execute(). */
    const BATCH = 100;

    /**
     * Seconds a stage may start new batches for, so one night cannot swallow a backlog whole.
     *
     * A time and not a number of rows: with a fixed number, a site that delivers more
     * notifications a day than that falls further behind every night. Each stage has its own, so
     * a backlog in the first one does not keep the others from running.
     */
    const STAGE_SECONDS = 1800;

    /**
     * Returns the localised name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return strings::get('task_apply_retention');
    }

    /**
     * Applies every enabled stage of the policy.
     *
     * @return void
     */
    public function execute(): void {
        $retention = new retention();
        $counts = [];

        foreach (retention::stages() as $stage) {
            if (!$retention->stage_enabled($stage)) {
                continue;
            }
            $counts[$stage] = $stage == retention::STAGE_PURGE
                ? $this->run_purge($retention)
                : $this->run_stage($retention, $stage);
            if ($stage == retention::STAGE_PURGE) {
                mtrace('local_mail: ' . $stage . ': ' . $counts[$stage] . ' messages deleted with their files');
            } else {
                mtrace('local_mail: ' . $stage . ': ' . $counts[$stage] . ' messages per user, '
                    . 'threshold ' . $retention->days($stage) . ' days');
            }
        }

        if (!$counts) {
            mtrace('local_mail: the retention policy is switched off or every threshold is zero');
            return;
        }

        retention_applied::create_from_counts($counts)->trigger();
    }

    /**
     * Applies one stage.
     *
     * @param retention $retention Selection to read the rows from.
     * @param string $stage One of the retention STAGE_* constants.
     * @return int Number of rows acted on.
     */
    private function run_stage(retention $retention, string $stage): int {
        $done = 0;
        $lastid = 0;
        $deadline = time() + static::STAGE_SECONDS;

        do {
            $records = $retention->batch($stage, $lastid, static::BATCH);
            if (!$records) {
                return $done;
            }

            /*
             * Walked by id rather than paged by offset. Every row acted on here stops
             * matching the query that found it, so re-reading from the start -- which is
             * what empty_trash does -- would work only as long as every row transitions.
             * A row an exemption spares would sit at the front of the result set for
             * ever and the loop would never end.
             */
            foreach ($records as $record) {
                $lastid = (int) $record->id;
                if ($this->apply($retention, $stage, $record)) {
                    $done++;
                }
            }
        } while (time() < $deadline);

        if ($retention->batch($stage, $lastid, 1)) {
            $this->report_rows_left($stage);
        }

        return $done;
    }

    /**
     * Deletes the messages nobody holds any more.
     *
     * @param retention $retention Selection to read the ids from.
     * @return int Number of messages deleted.
     */
    private function run_purge(retention $retention): int {
        $done = 0;
        $lastid = 0;
        $deadline = time() + static::STAGE_SECONDS;

        do {
            /*
             * Walked by id, as the other stages are, so that the messages somebody still holds
             * are passed over once a run and not once a batch.
             */
            $ids = $retention->purgeable($lastid, static::BATCH);
            if (!$ids) {
                return $done;
            }
            $lastid = end($ids);

            /*
             * A message something still answers is kept, and an answer has a higher id than what
             * it answers. The walk has left the answered message behind by the time the answer
             * goes, so what each batch referred to is asked for again right away, until a whole
             * thread nobody holds is gone.
             */
            while ($ids) {
                $references = $retention->references($ids);
                $done += message::purge($ids);
                $ids = $retention->purgeable(0, count($references), $references);
            }
        } while (time() < $deadline);

        if ($retention->purgeable($lastid, 1)) {
            $this->report_rows_left(retention::STAGE_PURGE);
        }

        return $done;
    }

    /**
     * Writes to the task log that a stage ran out of time before it ran out of work.
     *
     * @param string $stage One of the retention STAGE_* constants.
     */
    private function report_rows_left(string $stage): void {
        mtrace('local_mail: ' . $stage . ': stopped after ' . static::STAGE_SECONDS . ' seconds with work left, '
            . 'which the next run continues; schedule the task more often if this repeats');
    }

    /**
     * Moves one person's copy of one message to the next state.
     *
     * @param retention $retention Selection the row was read from.
     * @param string $stage One of the retention STAGE_* constants, except STAGE_PURGE.
     * @param \stdClass $record Row of local_mail_message_users.
     * @return bool Whether the row was acted on.
     */
    private function apply(retention $retention, string $stage, \stdClass $record): bool {
        /*
         * Through set_deleted() and never with raw SQL. That method is the only thing
         * that keeps local_mail_message_labels in step with local_mail_message_users,
         * and message_search reads whichever of the two a listing happens to use -- so a
         * bulk update here would leave a message the inbox has trashed still sitting
         * under its label, with no error and nothing to notice it.
         */
        try {
            $message = message::get((int) $record->messageid);
            $user = user::get((int) $record->userid);
        } catch (\local_mail\exception $e) {
            // The message or the user went away between the query and here.
            return false;
        }

        if (!$message->has_participant($user) || !$retention->applies($stage, (int) $record->id)) {
            /*
             * Somebody changed this row after it was selected -- restored it, emptied their own
             * trash, or starred, labelled or answered the message to keep it. Their action is
             * the more recent one, so it stands.
             */
            return false;
        }

        $message->set_deleted($user, $stage == retention::STAGE_TRASH_UPDATES ? message::DELETED : message::DELETED_FOREVER);

        return true;
    }
}
