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
 * Unit tests for local_completionreport\report_manager.
 *
 * Run with:
 *   vendor/bin/phpunit local/completionreport/tests/report_manager_test.php
 *
 * @package   local_completionreport
 * @category  test
 * @copyright 2026 Your Name <you@example.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_completionreport;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/completion/criteria/completion_criteria_activity.php');

/**
 * Unit test suite for report_manager.
 *
 * @covers \local_completionreport\report_manager
 */
class report_manager_test extends \advanced_testcase {

    /** @var report_manager The class under test. */
    protected report_manager $manager;

    /**
     * Set up fixtures before each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
        $this->manager = new report_manager();
    }

    // ------------------------------------------------------------------ //
    // get_all_users()
    // ------------------------------------------------------------------ //

    /**
     * Test that get_all_users() returns created users, ordered by lastname.
     */
    public function test_get_all_users_returns_users_ordered_by_lastname(): void {
        $this->getDataGenerator()->create_user(['lastname' => 'Zebra',  'firstname' => 'Alice']);
        $this->getDataGenerator()->create_user(['lastname' => 'Adams',  'firstname' => 'Bob']);
        $this->getDataGenerator()->create_user(['lastname' => 'Morris', 'firstname' => 'Carol']);

        $users     = $this->manager->get_all_users();
        $lastnames = array_column($users, 'lastname');

        // Filter to only the names we created (other test users may exist).
        $ours = array_filter($lastnames, fn($n) => in_array($n, ['Zebra', 'Adams', 'Morris']));
        $ours = array_values($ours);

        $this->assertSame(['Adams', 'Morris', 'Zebra'], $ours);
    }

    /**
     * Test that the guest user is excluded from get_all_users().
     */
    public function test_get_all_users_excludes_guest(): void {
        global $CFG;

        $users = $this->manager->get_all_users();
        $ids   = array_column($users, 'id');

        $this->assertNotContains((int) $CFG->siteguest, array_map('intval', $ids));
    }

    /**
     * Test that deleted users are excluded from get_all_users().
     */
    public function test_get_all_users_excludes_deleted_users(): void {
        global $DB;

        $deleted = $this->getDataGenerator()->create_user(['lastname' => 'Deleted']);
        delete_user($deleted);

        $users = $this->manager->get_all_users();
        $ids   = array_column($users, 'id');

        $this->assertNotContains((int) $deleted->id, array_map('intval', $ids));
    }

    // ------------------------------------------------------------------ //
    // get_user()
    // ------------------------------------------------------------------ //

    /**
     * Test that get_user() returns a valid user record.
     */
    public function test_get_user_returns_user(): void {
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Test', 'lastname' => 'User']);

        $result = $this->manager->get_user((int) $user->id);

        $this->assertNotFalse($result);
        $this->assertEquals('Test', $result->firstname);
        $this->assertEquals('User', $result->lastname);
    }

    /**
     * Test that get_user() returns false for a non-existent user ID.
     */
    public function test_get_user_returns_false_for_missing_user(): void {
        $result = $this->manager->get_user(999999);
        $this->assertFalse($result);
    }

    // ------------------------------------------------------------------ //
    // get_completion_data_for_user()
    // ------------------------------------------------------------------ //

    /**
     * Test that an empty array is returned for a user with no enrolments.
     */
    public function test_get_completion_data_returns_empty_for_unenrolled_user(): void {
        $user   = $this->getDataGenerator()->create_user();
        $result = $this->manager->get_completion_data_for_user((int) $user->id);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /**
     * Test that enrolled courses appear in the result, sorted by fullname.
     */
    public function test_get_completion_data_returns_enrolled_courses_sorted(): void {
        $user    = $this->getDataGenerator()->create_user();
        $courseZ = $this->getDataGenerator()->create_course(['fullname' => 'Zebra Course', 'enablecompletion' => 1]);
        $courseA = $this->getDataGenerator()->create_course(['fullname' => 'Alpha Course', 'enablecompletion' => 1]);

        $this->getDataGenerator()->enrol_user($user->id, $courseZ->id);
        $this->getDataGenerator()->enrol_user($user->id, $courseA->id);

        $result = $this->manager->get_completion_data_for_user((int) $user->id);

        $this->assertCount(2, $result);
        $this->assertEquals('Alpha Course', $result[0]->fullname);
        $this->assertEquals('Zebra Course', $result[1]->fullname);
    }

    /**
     * Test that a user with a completion record shows completed = true with a timecompleted value.
     */
    public function test_get_completion_data_reflects_completed_course(): void {
        global $DB;

        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        // Manually insert a completion record.
        $now = time();
        $DB->insert_record('course_completions', (object) [
            'userid'        => $user->id,
            'course'        => $course->id,
            'timeenrolled'  => $now - 1000,
            'timestarted'   => $now - 500,
            'timecompleted' => $now,
            'reaggregate'   => 0,
        ]);

        $result = $this->manager->get_completion_data_for_user((int) $user->id);

        $this->assertCount(1, $result);
        $this->assertTrue($result[0]->completed);
        $this->assertEquals($now, $result[0]->timecompleted);
    }

    /**
     * Test that a user enrolled in a course without a completion record shows completed = false.
     */
    public function test_get_completion_data_reflects_incomplete_course(): void {
        $user   = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $this->getDataGenerator()->enrol_user($user->id, $course->id);

        $result = $this->manager->get_completion_data_for_user((int) $user->id);

        $this->assertCount(1, $result);
        $this->assertFalse($result[0]->completed);
        $this->assertNull($result[0]->timecompleted);
    }

    /**
     * Test that the site course (SITEID) is never included in results.
     */
    public function test_get_completion_data_excludes_site_course(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();

        // Directly enrol user in site course (unusual but tests our exclusion).
        $DB->insert_record('user_enrolments', (object) [
            'userid'   => $user->id,
            'enrolid'  => 1,
            'status'   => ENROL_USER_ACTIVE,
            'timestart' => 0,
            'timeend'   => 0,
            'modifierid' => 2,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $result = $this->manager->get_completion_data_for_user((int) $user->id);
        $courseids = array_column($result, 'courseid');

        $this->assertNotContains(SITEID, $courseids);
    }
}
