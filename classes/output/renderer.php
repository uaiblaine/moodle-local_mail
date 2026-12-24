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
 * SPDX-FileCopyrightText: 2012-2014 Institut Obert de Catalunya <https://ioc.gencat.cat>
 * SPDX-FileCopyrightText: 2014-2019 Marc Català <reskit@gmail.com>
 * SPDX-FileCopyrightText: 2016-2026 Albert Gasset <albertgasset@fsfe.org>
 * SPDX-FileCopyrightText: 2023-2024 Proyecto UNIMOODLE <direccion.area.estrategia.digital@uva.es>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace local_mail\output;

use local_mail\message;
use local_mail\user;

/**
 * Renders the output of the plugin: message content, dates, notifications and the Svelte app scripts.
 *
 * @package    local_mail
 * @copyright  2012-2025 Institut Obert de Catalunya, Marc Català, Albert Gasset, Proyecto UNIMOODLE
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends \plugin_renderer_base {
    /**
     * Helper method that returns the renderer instance with the correct return type.
     *
     * @return static
     */
    public static function get_instance(): static {
        // phpcs:ignore
        global $PAGE;

        // phpcs:ignore
        return $PAGE->get_renderer('local_mail');
    }

    /**
     * Returns the URL of the icon representing the format of a file.
     *
     * @param \stored_file $file File object.
     * @return string
     */
    public function file_icon_url(\stored_file $file): string {
        global $CFG;

        // Size is deprecated since Moodle 4.3.
        $size = $CFG->branch >= 403 ? null : 24;

        return $this->image_url(file_file_icon($file, $size))->out(false);
    }

    /**
     * Returns the URL of a file.
     *
     * @param \stored_file $file File object.
     * @return string
     */
    public function file_url(\stored_file $file): string {
        $fileurl = \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        );
        return $fileurl->out(false);
    }

    /**
     * Returns the formatted content of a message.
     *
     * @param message $message Message.
     * @return string
     */
    public function formatted_message_content(message $message): string {
        global $CFG;

        require_once("$CFG->libdir/filelib.php");

        $context = $message->course->get_context();
        $content = file_rewrite_pluginfile_urls(
            $message->content,
            'pluginfile.php',
            $context->id,
            'local_mail',
            'message',
            $message->id
        );

        return format_text($content, $message->format, ['context' => $context, 'filter' => true, 'para' => false]);
    }

    /**
     * Returns a formatted date and time.
     *
     * The format used depends on the current date:
     * - Same day: hour and minute.
     * - Same year: abbreviated month and day.
     * - Previous years: year, month number and day.
     *
     * @param int $time Unix timestamp.
     * @param bool $full Return full date and time.
     * @param ?int $now Unix timestamp to use as "now" time.
     * @param ?string $timezone Name of the time zone, or null for the one of the current user.
     * @return string
     */
    public function formatted_time(int $time, $full = false, $now = null, ?string $timezone = null): string {
        $now = $now ?? time();
        $timezone = $timezone ?? \core_date::get_user_timezone();
        $tz = new  \DateTimeZone($timezone);

        $today = new \DateTime();
        $today->setTimezone($tz);
        $today->setTimestamp($now);
        $today->setTime(0, 0, 0);

        $year = new \DateTime();
        $year->setTimezone($tz);
        $year->setTimestamp($now);
        $year->setDate($year->format('Y'), 1, 1);
        $year->setTime(0, 0, 0);

        if ($full) {
            return  userdate($time, get_string('strftimedatetime', 'langconfig'), $timezone);
        } else if ($time > $now) {
            return userdate($time, get_string('strftimedatefullshort', 'langconfig'), $timezone);
        } else if ($time >= $today->getTimestamp()) {
            return userdate($time, get_string('strftimetime', 'langconfig'), $timezone);
        } else if ($time >= $year->getTimestamp()) {
            return userdate($time, get_string('strftimedateshortmonthabbr', 'langconfig'), $timezone);
        } else {
            return userdate($time, get_string('strftimedatefullshort', 'langconfig'), $timezone);
        }
    }

    /**
     * Returns the language and time zone of users, for the notifications written to them.
     *
     * @param int[] $userids IDs of the users.
     * @return \stdClass[] Records with the fields id, lang and timezone, indexed by user ID.
     */
    public static function recipient_locales(array $userids): array {
        global $DB;

        return $DB->get_records_list('user', 'id', $userids, '', 'id, lang, timezone');
    }

    /**
     * Returns the notification for a recipient of a message, in their language and time zone.
     *
     * @param message $message Message.
     * @param user $recipient Recipient.
     * @param ?\stdClass $locale Record of the recipient from {@see self::recipient_locales()}, for a
     *     caller that notifies many, or null to read it here.
     * @return \core\message\message
     */
    public function notification(message $message, user $recipient, ?\stdClass $locale = null): \core\message\message {
        global $CFG;

        $locale = $locale ?? self::recipient_locales([$recipient->id])[$recipient->id] ?? new \stdClass();
        $lang = $locale->lang ?? '';
        if ($lang === '' || !get_string_manager()->translation_exists($lang, false)) {
            $lang = $CFG->lang;
        }

        $previouslang = force_current_language($lang);
        try {
            return $this->localised_notification($message, $recipient, \core_date::get_user_timezone($locale));
        } finally {
            force_current_language($previouslang);
        }
    }

    /**
     * Returns the notification for a recipient of a message, in the current language.
     *
     * @param message $message Message.
     * @param user $recipient Recipient.
     * @param string $timezone Name of the time zone of the recipient.
     * @return \core\message\message
     */
    private function localised_notification(message $message, user $recipient, string $timezone): \core\message\message {
        global $CFG, $SITE;

        assert(!$message->draft);
        assert($message->has_recipient($recipient));

        require_once("$CFG->libdir/filelib.php");

        $course = $message->course;
        $context = $course->get_context();
        $sender = $message->sender();

        $url = new \moodle_url('/local/mail/view.php', ['t' => 'inbox', 'm' => $message->id]);
        $sitename = format_string($SITE->shortname, true, ['context' => \context_system::instance()]);
        $coursename = format_string($course->fullname, true, ['context' => $context]);
        $content = $this->formatted_message_content($message);
        $fs = get_file_storage();
        $files = $fs->get_area_files($context->id, 'local_mail', 'message', $message->id, 'filepath, filename', false);
        $attachments = [];
        foreach ($files as $file) {
            $attachments[] = [
                'path' => ltrim($file->get_filepath() . $file->get_filename(), '/'),
                'size' => display_size($file->get_filesize()),
                'url' => $this->file_url($file),
                'icon' => $this->file_icon_url($file),
            ];
        }

        $notification = new \core\message\message();
        $notification->courseid = $message->course->id;
        $notification->component = 'local_mail';
        $notification->name = 'mail';
        $notification->userfrom = $sender->id;
        $notification->userto = $recipient->id;
        $notification->subject = strings::get('notificationsubject', $sitename);
        $notification->fullmessage = $this->render_from_template('local_mail/notification_text', [
            'coursename' => $coursename,
            'sendername' => $sender->fullname(),
            'date' => $this->formatted_time($message->time, true, null, $timezone),
            'subject' => $message->subject,
            'content' => format_text_email($content, FORMAT_HTML),
            'hasattachments' => count($attachments) > 0,
            'attachments' => $attachments,
            'viewurl' => $url->out(false),
        ]);
        $notification->fullmessageformat = FORMAT_PLAIN;
        $notification->fullmessagehtml = $this->render_from_template('local_mail/notification_html', [
            'coursename' => $coursename,
            'courseurl' => $course->url(),
            'sendername' => $sender->fullname(),
            'senderurl' => $sender->profile_url($course),
            'date' => $this->formatted_time($message->time, true, null, $timezone),
            'subject' => $message->subject,
            'content' => $content,
            'hasattachments' => count($attachments) > 0,
            'attachments' => $attachments,
            'viewurl' => $url->out(false),
        ]);
        $notification->smallmessage = strings::get('notificationsmallmessage', [
            'user' => $sender->fullname(),
            'course' => $course->fullname,
        ]);
        $notification->notification = 1;
        $notification->contexturl = $url->out(false);
        $notification->contexturlname = $message->subject;

        return $notification;
    }

    /**
     * Returns the mount point of the mailbox app and the data it starts from.
     *
     * The data is printed inside a script element. The JSON_HEX_* flags write <, >, &, ' and "
     * as \u escapes, so no value, a customised lang string among them, can close that element.
     *
     * @param array $data Initial data of the app, read as window.local_mail_view_data.
     * @return string
     */
    public function mailbox_view(array $data): string {
        return $this->render_from_template('local_mail/view', [
            'data' => json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        ]);
    }

    /**
     * Returns the script tags needed for a svelte entry script.
     *
     * CSS files are included in the head, or printed as link elements beside the script when
     * the head has already been written, as HTML allows a stylesheet link in the body.
     *
     * @param string $file Source file name, e.g. "src/view.ts"
     * @return string
     */
    public function svelte_script(string $file): string {
        global $CFG;

        $latecssurls = [];

        if (!empty($CFG->local_mail_devserver)) {
            $jsurl = $CFG->local_mail_devserver . '/' . $file;
        } else {
            $manifestpath = $CFG->dirroot . '/local/mail/svelte/build/manifest.json';
            $manifest = json_decode(file_get_contents($manifestpath), true);
            if (!$manifest || empty($manifest[$file])) {
                throw new \coding_exception('local_mail: invalid svelte manifest or script name "' . $file . '"');
            }
            $jsurl = $CFG->wwwroot . '/local/mail/svelte/build/' . $manifest[$file]['file'];
            $chunks = [$file];
            $cssurls = [];
            while ($file = array_pop($chunks)) {
                foreach ($manifest[$file]['imports'] ?? [] as $jsfile) {
                    $chunks[] = $jsfile;
                }
                foreach ($manifest[$file]['css'] ?? [] as $cssfile) {
                    $cssurls[] = new \moodle_url('/local/mail/svelte/build/' . $cssfile);
                }
            }
            foreach ($cssurls as $cssurl) {
                if ($this->page->requires->is_head_done()) {
                    $latecssurls[] = $cssurl->out(false);
                } else {
                    $this->page->requires->css($cssurl);
                }
            }
        }

        return $this->render_from_template('local_mail/app_script', [
            'cssurls' => $latecssurls,
            'jsurl' => $jsurl,
        ]);
    }
}
