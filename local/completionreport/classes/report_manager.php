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

/**
 * Report manager class for local_completionreport.
 *
 * Encapsulates all database queries so they can be unit-tested
 * independently of the page layer.
 *
 * @package   local_completionreport
 * @copyright 2026 Your Name <you@example.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_completionreport;

defined('MOODLE_INTERNAL') || die();

/**
 * Provides data retrieval methods for the completion report.
 *
 * @package   local_completionreport
 * @copyright 2026 Your Name <you@example.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_manager {

    /**
     * Return all non-guest, non-deleted users on the site, ordered by lastname, firstname.
     *
     * @return array Array of user records (id, firstname, lastname, email).
     */
    public function get_all_users(): array {
        global $DB, $CFG;

        $guestid = $CFG->siteguest ?? 1;

        $sql = 'SELECT id, firstname, lastname, email
                  FROM {user}
                 WHERE deleted  = 0
                   AND id      != :guestid
                   AND id      != :adminid
              ORDER BY lastname ASC, firstname ASC';

        $params = [
            'guestid' => $guestid,
            'adminid' => 0, // Exclude the built-in admin placeholder (id=0 never exists but be explicit).
        ];

        // Exclude site guest explicitly; leave admin visible so admins can check their own data.
        return array_values($DB->get_records_sql($sql, $params));
    }

    /**
     * Return completion data for every course the given user is enrolled in,
     * sorted by course fullname ascending.
     *
     * Each returned object contains:
     *   - courseid   int
     *   - fullname   string
     *   - completed  bool   (true if the user has a completion record with timecompleted > 0)
     *   - timecompleted int|null
     *
     * @param int $userid The ID of the user to report on.
     * @return array Array of stdClass objects, one per enrolled course.
     */
    public function get_completion_data_for_user(int $userid): array {
        global $DB;

        // Fetch all courses the user is enrolled in (active enrolments only).
        $sql = "SELECT DISTINCT c.id   AS courseid,
                                c.fullname,
                                cc.timecompleted
                           FROM {course} c
                           JOIN {enrol} e          ON e.courseid = c.id
                           JOIN {user_enrolments} ue ON ue.enrolid = e.id
                      LEFT JOIN {course_completions} cc
                                ON cc.course = c.id
                               AND cc.userid = :userid2
                          WHERE ue.userid  = :userid
                            AND ue.status  = :active
                            AND c.id      != :siteid
                       ORDER BY c.fullname ASC";

        $params = [
            'userid'  => $userid,
            'userid2' => $userid,
            'active'  => ENROL_USER_ACTIVE,
            'siteid'  => SITEID,
        ];

        $rows = $DB->get_records_sql($sql, $params);

        $results = [];
        foreach ($rows as $row) {
            $obj                 = new \stdClass();
            $obj->courseid       = (int) $row->courseid;
            $obj->fullname       = $row->fullname;
            $obj->completed      = (!empty($row->timecompleted) && $row->timecompleted > 0);
            $obj->timecompleted  = $obj->completed ? (int) $row->timecompleted : null;
            $results[]           = $obj;
        }

        return $results;
    }

    /**
     * Retrieve a single user record by ID.
     *
     * @param int $userid The user ID to look up.
     * @return \stdClass|false The user record or false if not found.
     */
    public function get_user(int $userid) {
        global $DB;
        return $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id, firstname, lastname, email');
    }
}
