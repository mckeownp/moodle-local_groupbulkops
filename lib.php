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
 * Navigation hooks for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds "Bulk Group Operations" to the course secondary navigation (the horizontal tab
 * bar on course pages). It will appear in the "More" dropdown if there are
 * already 5+ primary tabs, otherwise as a top-level tab.
 *
 * @param navigation_node $navigation
 * @param stdClass        $course
 * @param context         $context
 */
function local_groupbulkops_extend_navigation_course(
    navigation_node $navigation,
    stdClass $course,
    context $context
): void {
    if (!has_capability('local/groupbulkops:use', $context)) {
        return;
    }

    $url = new moodle_url('/local/groupbulkops/index.php', ['id' => $course->id]);

    $navigation->add(
        get_string('bulkgroupops', 'local_groupbulkops'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'local_groupbulkops',
        new pix_icon('i/group', '')
    );

    // Try adding into Participants dropdown menu if it's there.
    $usersnode = $navigation->get('users');
    if (!$usersnode) {
        return;
    }

    // Container node with no action — its text becomes the optgroup heading.
    $bulknode = $usersnode->add_node(navigation_node::create(
        get_string('bulk', 'local_groupbulkops'), // Heading for menu section, eg,  "Bulk".
        null,
        navigation_node::TYPE_CONTAINER,
        null,
        'local_groupbulkops'
    ));

    $bulknode->add_node(navigation_node::create(
        get_string('bulkgroupops', 'local_groupbulkops'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'local_groupbulkops_link',
        new pix_icon('i/group', '')
    ));
}
