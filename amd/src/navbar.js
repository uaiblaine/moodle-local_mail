// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Renders the unread-message badge on the Mail envelope icon in the navbar.
 *
 * @module     local_mail/navbar
 * @copyright  2026 Albert Gasset <albertgasset@fsfe.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import SessionStorage from 'core/sessionstorage';

/** @var {number} How long a count is reused by the next pages of the same tab, in milliseconds. */
const LIFETIME = 60000;

/**
 * Returns the storage key of the count of a user.
 *
 * The id is part of it because the storage belongs to the tab: the next person to log in there,
 * or an administrator logged in as somebody else, must not see another user's count.
 *
 * @param {number} userid ID of the current user.
 * @return {string}
 */
const storageKey = (userid) => `local_mail/navbar/${userid}`;

/**
 * Returns the count stored by a recent page.
 *
 * @param {number} userid ID of the current user.
 * @return {number|null} Number of unread messages, or null if there is no recent count.
 */
const storedCount = (userid) => {
    try {
        const {count, time} = JSON.parse(SessionStorage.get(storageKey(userid)) || '{}');
        const age = Date.now() - time;
        return Number.isInteger(count) && age >= 0 && age < LIFETIME ? count : null;
    } catch (error) {
        return null;
    }
};

/**
 * Shows a count in the badge, which is hidden for zero.
 *
 * @param {HTMLElement} badge Element of the badge.
 * @param {number} count Number of unread messages.
 */
const showCount = (badge, count) => {
    if (count > 0) {
        badge.textContent = new Intl.NumberFormat().format(count);
        badge.hidden = false;
    }
};

/**
 * Drops the stored count, on the mailbox page.
 *
 * Messages are read there, and the page the user goes to next would show the old count.
 *
 * @param {number} userid ID of the current user.
 */
export const forget = (userid) => {
    SessionStorage.set(storageKey(userid), '');
};

/**
 * Fills the badge, from a recent count or from the server.
 *
 * @param {number} userid ID of the current user.
 */
export const init = (userid) => {
    const badge = document.querySelector('#local-mail-navbar .local-mail-navbar-count');
    if (!badge) {
        return;
    }

    const stored = storedCount(userid);
    if (stored !== null) {
        showCount(badge, stored);
        return;
    }

    /*
     * Primary only, matching what the inbox lists. Counting both categories here would
     * make this badge disagree with the first screen the user lands on, which is the
     * one place a wrong number is guaranteed to be noticed. Unread generated mail is
     * counted by the updates tray inside the mailbox instead.
     */
    const request = {
        methodname: 'local_mail_count_messages',
        args: {
            query: {
                roles: ['to', 'cc', 'bcc'],
                category: 'primary',
                unread: true,
            },
        },
    };

    Ajax.call([request])[0].then((count) => {
        SessionStorage.set(storageKey(userid), JSON.stringify({count, time: Date.now()}));
        showCount(badge, count);
        return count;
    }).catch(() => {
        // Leave the badge hidden on failure; core/ajax already logs the error.
    });
};
