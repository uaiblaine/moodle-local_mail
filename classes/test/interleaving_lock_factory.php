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

namespace local_mail\test;

/**
 * Lock factory that lets another session act just before a lock of a draft is granted.
 *
 * @package    local_mail
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class interleaving_lock_factory implements \core\lock\lock_factory {
    /** @var ?callable What the other session does, called once. */
    public static $action = null;

    /** @var string Type of the locks. */
    private string $type;

    /**
     * Constructor.
     *
     * @param string $type Type of the locks.
     */
    public function __construct($type) {
        $this->type = $type;
    }

    /**
     * Returns whether a timeout is supported.
     *
     * @return bool
     */
    public function supports_timeout() {
        return true;
    }

    /**
     * Returns whether locks are released when the process ends.
     *
     * @return bool
     */
    public function supports_auto_release() {
        return true;
    }

    /**
     * Returns whether the factory can be used.
     *
     * @return bool
     */
    public function is_available() {
        return true;
    }

    /**
     * Returns a lock, after the action of the other session.
     *
     * @param string $resource Name of the resource.
     * @param int $timeout Seconds to wait.
     * @param int $maxlifetime Seconds the lock may be held.
     * @return \core\lock\lock
     */
    public function get_lock($resource, $timeout, $maxlifetime = 86400) {
        if ($this->type == 'local_mail_draft' && self::$action) {
            $action = self::$action;
            self::$action = null;
            $action();
        }
        return new \core\lock\lock($resource, $this);
    }

    /**
     * Releases a lock.
     *
     * @param \core\lock\lock $lock Lock.
     * @return bool
     */
    public function release_lock(\core\lock\lock $lock) {
        return true;
    }
}
