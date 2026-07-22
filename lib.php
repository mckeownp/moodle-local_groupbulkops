<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Navigation hooks for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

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
}
