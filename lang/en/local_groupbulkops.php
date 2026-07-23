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

$string['addfailed']             = 'Failed to add {$a->user} to "{$a->group}"';
$string['addonly']               = 'Add students to groups (keep existing members)';
$string['advancedmode']          = 'Advanced mode (<i>student,group</i> per line)';
$string['backtocourse']          = 'Back to course';
$string['bulk']                  = 'Bulk';
$string['bulkgroupops']          = 'Bulk Group Operations';
$string['fastmode']              = 'Fast mode (students → one group)';
$string['groupbulkops:use']      = 'Use the Bulk Group Operations tool';
$string['groupcreated']          = 'Created group: {$a}';
$string['groupnotfound']         = 'Group not found and could not be created: {$a}';
$string['invalidline']           = 'Skipped invalid line (expected student,group): {$a}';
$string['linenum']               = 'Line {$a}';
$string['managegroups']          = 'Bulk Group Operations';
$string['newgroupname']          = 'Create new group (leave blank to use selection above)';
$string['newgroupname_help']     = 'If filled in, a new group with this name will be created and all listed students will be added to it.';
$string['noentries']             = 'No valid entries found in the list.';
$string['nogroupselected']       = 'Please select an existing group or enter a new group name.';
$string['noidoremail']           = '(No ID or email!)';
$string['pluginname']            = 'Bulk Group Operations';
$string['populatebutton']        = 'Populate list with current members ↓';
$string['populateselectgroup']   = 'Please select an existing group to populate from.';
$string['previewdone']           = 'Preview complete — {$a->added} would be added, {$a->removed} would be removed, {$a->skipped} would be skipped, {$a->errors} errors found.';
$string['previewheading']        = 'Validation preview';
$string['previewnotice']         = 'This is a dry run — no changes have been made. Review the plan below, then click <strong>Process</strong> to apply it.';
$string['privacy:metadata']      = 'The Bulk Group Operations plugin does not store any personal data itself; it only adds and removes course group membership using core Moodle APIs.';
$string['process']               = 'Process';
$string['processingdone']        = 'Done — {$a->added} added, {$a->removed} removed, {$a->skipped} skipped, {$a->errors} errors.';
$string['results']               = 'Results';
$string['studentadded']          = 'Added {$a->user} to group "{$a->group}"';
$string['studentalreadymember']  = '{$a->user} was already in group "{$a->group}" — skipped';
$string['studentgrouplist']      = 'Student–Group list';
$string['studentgrouplist_help'] = 'Paste one entry per line in the format: <code>studentid_or_email,groupname</code><br>
Two columns copied directly from a spreadsheet (tab-separated) are also accepted.<br>
Examples:<pre>jsmith@example.com,Tutorial-A<br>1234567,Tutorial-B</pre> or <pre>Lee Major|tab|Group2<br>Bingle Bonk|tab|Group3</pre>';
$string['studentlist']           = 'Student list';
$string['studentlist_help']      = 'Paste one student ID or email per line.<br><b>Note:</b> If a line is comma or tab delimited then the first item on the line is used. The rest are ignored.
 Tabs take precedence, allowing for items with commas, just like in advanced mode.
 This allows for pre-populating the list with something readable and allows you to paste in something for readable (eg, ID, Name, email)';
$string['studentremoved']        = 'Removed {$a->user} from group "{$a->group}" (sync)';
$string['syncgroups']            = 'Sync: remove unlisted students from listed groups';
$string['syncmode']              = 'Sync mode';
$string['syncmode_help']         = 'When Sync is checked, any student currently in one of the listed groups who is <strong>not</strong> in your list will be <strong>removed</strong> from that group. Use with care.';
$string['syncmodefast']          = 'Sync mode';
$string['syncmodefast_help']     = 'When Sync is checked, any student currently in selected group who is <strong>not</strong> in your list will be <strong>removed</strong> from the group. Use with care.';
$string['targetgroup']           = 'Target group';
$string['targetgroup_help']      = 'Select an existing group, or type a new group name in the box below to create it.';
$string['unknownuser']           = 'User ID {$a}';
$string['userenrolcheck']        = 'Warning: {$a->user} is not enrolled in this course — skipped';
$string['usernotfound']          = 'User not found: {$a}';
$string['validate']              = 'Validate (dry run)';
