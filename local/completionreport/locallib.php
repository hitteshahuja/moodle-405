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
 * Library functions for local_completionreport.
 *
 * Hooks into Moodle's navigation to add the report link under
 * Site administration > Reports.
 *
 * @package   local_completionreport
 * @copyright 2026 Your Name <you@example.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Extend the navigation tree to add the report under Site administration > Reports.
 *
 * @param navigation_node $navigation The navigation node to extend.
 * @return void
 */
function local_completionreport_extend_navigation_administration(navigation_node $navigation) {
    $context = context_system::instance();

    if (!has_capability('local/completionreport:view', $context)) {
        return;
    }

    $reportsnode = $navigation->find('reports', navigation_node::TYPE_CONTAINER);
    if (!$reportsnode) {
        return;
    }

    $url = new moodle_url('/local/completionreport/index.php');
    $reportsnode->add(
        get_string('completionreport', 'local_completionreport'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'local_completionreport',
        new pix_icon('i/report', '')
    );
}
