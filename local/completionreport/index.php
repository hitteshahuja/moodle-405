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
 * Main report page for local_completionreport.
 *
 * Step 1 – no userid param: show user selector.
 * Step 2 – userid param present: show completion table for that user.
 *
 * @package   local_completionreport
 * @copyright 2026 Your Name <you@example.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');

use local_completionreport\report_manager;
use moodle_url;
require_login();

$context = context_system::instance();
require_capability('local/completionreport:view', $context);

$userid = optional_param('userid', 0, PARAM_INT);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/completionreport/index.php', $userid ? ['userid' => $userid] : []));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('completionreport', 'local_completionreport'));
$PAGE->set_heading(get_string('completionreport', 'local_completionreport'));

$manager = new report_manager();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('completionreport', 'local_completionreport'));

if ($userid === 0) {
    // ------------------------------------------------------------------ //
    // Step 1: User selector.
    // ------------------------------------------------------------------ //
    $users = $manager->get_all_users();

    if (empty($users)) {
        echo $OUTPUT->notification(get_string('nousers', 'local_completionreport'), 'info');
    } else {
        $options = [['value' => '', 'label' => get_string('choosedots')]];
        foreach ($users as $user) {
            $options[] = ['value' => $user->id, 'label' => $user->firstname . ' ' . $user->lastname];
        }

        $templatecontext = [
            'url'     => new moodle_url('/local/completionreport/index.php'),
            'options' => $options,
        ];

        echo $OUTPUT->render_from_template('local_completionreport/user_selector', $templatecontext);
    }

} else {
    // ------------------------------------------------------------------ //
    // Step 2: Completion table for the selected user.
    // ------------------------------------------------------------------ //
    $user = $manager->get_user($userid);

    if (!$user) {
        echo $OUTPUT->notification(get_string('invaliduser', 'error'), 'error');
        echo $OUTPUT->footer();
        exit;
    }

    $completiondata = $manager->get_completion_data_for_user($userid);

    $templatecontext = [
        'backurl'        => new moodle_url('/local/completionreport/index.php'),
        'fullname'       => get_string('viewreportfor', 'local_completionreport', $user->firstname . ' ' . $user->lastname),
        'hasdata'        => !empty($completiondata),
        'completiondata' => [],
    ];

    foreach ($completiondata as $row) {
        $statusstr = $row->completed ? get_string('complete', 'local_completionreport') : get_string('notcomplete', 'local_completionreport');
        $timestr   = $row->completed ? userdate($row->timecompleted, get_string('strftimedatetime', 'langconfig')) : '-';

        $templatecontext['completiondata'][] = [
            'courseurl'  => new moodle_url('/course/view.php', ['id' => $row->courseid]),
            'coursename' => format_string($row->fullname),
            'status'     => $statusstr,
            'time'       => $timestr,
            'completed'  => $row->completed,
        ];
    }

    echo $OUTPUT->render_from_template('local_completionreport/report', $templatecontext);
}

echo $OUTPUT->footer();
