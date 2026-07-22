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
 * Language strings for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname']              = 'Bulk Group Operations';
$string['bulkgroupops']            = 'Bulk Group Operations';

// Page titles & headings.
$string['managegroups']            = 'Bulk Group Operations';
$string['advancedmode']            = 'Advanced mode (student,group per line)';
$string['fastmode']                = 'Fast mode (students → one group)';

// Advanced mode.
$string['studentgrouplist']        = 'Student–Group list';
$string['studentgrouplist_help']   = 'Paste one entry per line in the format: <code>studentid_or_email,groupname</code><br>
Two columns copied directly from a spreadsheet (tab-separated) are also accepted.<br>
Example:<br><pre>jsmith@example.com,Tutorial-A\n1234567,Tutorial-B</pre>';
$string['syncmode']                = 'Sync mode';
$string['syncmode_help']           = 'When checked, any student currently in one of the listed groups who is <strong>not</strong> in your list will be <strong>removed</strong> from that group. Use with care.';
$string['addonly']                 = 'Add students to groups (keep existing members)';
$string['syncgroups']              = 'Sync: remove unlisted students from listed groups';

// Fast mode.
$string['studentlist']             = 'Student list';
$string['studentlist_help']        = 'Paste one student ID or email per line.';
$string['targetgroup']             = 'Target group';
$string['targetgroup_help']        = 'Select an existing group, or type a new group name in the box below to create it.';
$string['newgroupname']            = 'Create new group (leave blank to use selection above)';
$string['newgroupname_help']       = 'If filled in, a new group with this name will be created and all listed students will be added to it.';

// Buttons.
$string['process']                 = 'Process';
$string['backtocourse']            = 'Back to course';

// Results.
$string['results']                 = 'Results';
$string['groupcreated']            = 'Created group: {$a}';
$string['studentadded']            = 'Added {$a->user} to group "{$a->group}"';
$string['studentremoved']          = 'Removed {$a->user} from group "{$a->group}" (sync)';
$string['studentalreadymember']    = '{$a->user} was already in group "{$a->group}" — skipped';
$string['usernotfound']            = 'User not found: {$a}';
$string['groupnotfound']           = 'Group not found and could not be created: {$a}';
$string['userenrolcheck']          = 'Warning: {$a->user} is not enrolled in this course — skipped';
$string['noentries']               = 'No valid entries found in the list.';
$string['invalidline']             = 'Skipped invalid line (expected student,group): {$a}';
$string['nogroupselected']         = 'Please select an existing group or enter a new group name.';
$string['processingdone']          = 'Done — {$a->added} added, {$a->removed} removed, {$a->skipped} skipped, {$a->errors} errors.';

// Capabilities.
$string['groupbulkops:use']        = 'Use the Bulk Group Operations tool';

// Privacy.
$string['privacy:metadata']        = 'The Bulk Group Operations plugin does not store any personal data itself; it only adds and removes course group membership using core Moodle APIs.';

// Validate / dry-run.
$string['validate']        = 'Validate (dry run)';
$string['previewheading']  = 'Validation preview';
$string['previewnotice']   = 'This is a dry run — no changes have been made. Review the plan below, then click <strong>Process</strong> to apply it.';
$string['previewdone']     = 'Preview complete — {$a->added} would be added, {$a->removed} would be removed, {$a->skipped} would be skipped, {$a->errors} errors found.';
$string['linenum']         = 'Line {$a}';
