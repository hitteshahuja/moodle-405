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
 * Custom Behat step definitions for local_completionreport.
 *
 * @package   local_completionreport
 * @category  test
 * @copyright 2026 Your Name <you@example.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL check — Behat loads these outside the normal Moodle bootstrap.

use Behat\Behat\Context\Context;

/**
 * Step definitions for the completion report plugin.
 */
class behat_local_completionreport extends behat_base {

    /**
     * Marks a course as completed for a user by directly writing to the DB.
     *
     * Example: Given the course "My Course" is marked complete for user "student1"
     *
     * @Given the course :coursename is marked complete for user :username
     * @param string $coursename The course fullname.
     * @param string $username   The username.
     */
    public function the_course_is_marked_complete_for_user(string $coursename, string $username): void {
        global $DB;

        $course = $DB->get_record('course', ['fullname' => $coursename], '*', MUST_EXIST);
        $user   = $DB->get_record('user',   ['username' => $username],   '*', MUST_EXIST);

        $existing = $DB->get_record('course_completions', [
            'userid' => $user->id,
            'course' => $course->id,
        ]);

        $now = time();

        if ($existing) {
            $existing->timecompleted = $now;
            $DB->update_record('course_completions', $existing);
        } else {
            $DB->insert_record('course_completions', (object) [
                'userid'        => $user->id,
                'course'        => $course->id,
                'timeenrolled'  => $now - 1000,
                'timestarted'   => $now - 500,
                'timecompleted' => $now,
                'reaggregate'   => 0,
            ]);
        }
    }
}
