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
 * Bulk Group Operations tool – main page.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir  . '/grouplib.php');
require_once(__DIR__ . '/classes/form/advanced_form.php');
require_once(__DIR__ . '/classes/form/fast_form.php');

use local_groupbulkops\processor;

// Parameters.
$courseid   = required_param('id', PARAM_INT);
$activemode = optional_param('activemode', 'advanced', PARAM_ALPHA);

// Auth & context.
$course  = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/groupbulkops:use', $context);

// Page setup.
$pageurl = new moodle_url('/local/groupbulkops/index.php', [
    'id'         => $courseid,
    'activemode' => $activemode,
]);

$PAGE->set_url($pageurl);
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('managegroups', 'local_groupbulkops'));
$PAGE->set_heading($course->fullname);

// Course groups for fast-mode selector.
$coursegroups = groups_get_all_groups($courseid);
$groupoptions = [];
foreach ($coursegroups as $g) {
    $groupoptions[$g->id] = $g->name;
}
asort($groupoptions);

// Forms.
$advancedform = new local_groupbulkops_advanced_form($pageurl, ['courseid' => $courseid]);
$fastform     = new local_groupbulkops_fast_form($pageurl, ['courseid' => $courseid, 'groups' => $groupoptions]);

// Submission handling.
$results = null;
$dryrun  = false;
$populatemessage = null;

if ($advancedform->is_cancelled() || $fastform->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
}

if ($activemode === 'fast' && $fastform->is_populate_button_pressed()) {
    require_sesskey();
    $existinggroupid = optional_param('existinggroup', 0, PARAM_INT);
    if ($existinggroupid <= 0) {
        $populatemessage = get_string('populateselectgroup', 'local_groupbulkops');
    } else {
        $proc = new processor($courseid);
        $fastform->set_studentlist_value($proc->get_group_roster($existinggroupid));
    }
} else if ($activemode === 'advanced' && ($data = $advancedform->get_data())) {
    require_sesskey();
    $dryrun = $advancedform->is_validate();
    $proc   = new processor($courseid, $dryrun);
    $proc->process_advanced($data->studentgrouplist, (bool)$data->syncmode);
    $results = $proc;
} else if ($activemode === 'fast' && ($data = $fastform->get_data())) {
    require_sesskey();
    $dryrun = $fastform->is_validate();
    $proc   = new processor($courseid, $dryrun);
    $proc->process_fast(
        $data->studentlist,
        (int)($data->existinggroup ?? 0),
        (string)($data->newgroupname ?? ''),
        (bool)($data->syncmode ?? 0)
    );
    $results = $proc;
}

// Output.
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managegroups', 'local_groupbulkops'));

if ($populatemessage !== null) {
    echo $OUTPUT->notification($populatemessage, 'warning');
}

// Results / preview block.
if ($results !== null) {
    if ($dryrun) {
        echo $OUTPUT->heading(get_string('previewheading', 'local_groupbulkops'), 3);
        echo $OUTPUT->notification(
            get_string('previewnotice', 'local_groupbulkops'),
            'info'
        );
    } else {
        echo $OUTPUT->heading(get_string('results', 'local_groupbulkops'), 3);
    }

    // Summary line.
    if ($dryrun) {
        $summarystr = get_string('previewdone', 'local_groupbulkops', (object)[
            'added'   => $results->added,
            'removed' => $results->removed,
            'skipped' => $results->skipped,
            'errors'  => $results->errors,
        ]);
    } else {
        $summarystr = get_string('processingdone', 'local_groupbulkops', (object)[
            'added'   => $results->added,
            'removed' => $results->removed,
            'skipped' => $results->skipped,
            'errors'  => $results->errors,
        ]);
    }
    $summarytype = $results->errors > 0 ? 'warning' : ($dryrun ? 'info' : 'success');
    echo $OUTPUT->notification($summarystr, $summarytype);

    // Per-line log.
    if (!empty($results->log)) {
        echo html_writer::start_tag('div', [
            'class' => 'local-groupbulkops-log list-group mb-4',
            'style' => 'max-height:500px;overflow-y:auto;font-family:monospace;font-size:.9em',
        ]);
        foreach ($results->log as $entry) {
            $lineprefix = $entry['line'] !== null
                ? html_writer::tag(
                    'span',
                    get_string('linenum', 'local_groupbulkops', $entry['line']),
                    ['class' => 'badge bg-secondary me-2', 'style' => 'font-size:.8em']
                )
                : '';

            $icon = match ($entry['type']) {
                'success'   => '✔ ',
                'info'      => '→ ', // Dry-run would-do.
                'warning'   => '⚠ ',
                'danger'    => '✖ ',
                'secondary' => '— ', // Already a member / no-op.
                default     => '  ',
            };
            $cls = 'list-group-item list-group-item-' . $entry['type'] . ' py-1';
            echo html_writer::tag('div', $lineprefix . $icon . $entry['msg'], ['class' => $cls]);
        }
        echo html_writer::end_tag('div');
    }
}

// Mode tabs.
$tabs = [
    new tabobject(
        'advanced',
        new moodle_url($pageurl, ['activemode' => 'advanced']),
        get_string('advancedmode', 'local_groupbulkops')
    ),
    new tabobject(
        'fast',
        new moodle_url($pageurl, ['activemode' => 'fast']),
        get_string('fastmode', 'local_groupbulkops')
    ),
];
echo $OUTPUT->tabtree($tabs, $activemode);

// Render active form.
if ($activemode === 'fast') {
    $fastform->display();
} else {
    $advancedform->display();
}

// Back link.
echo html_writer::tag(
    'p',
    html_writer::link(
        new moodle_url('/course/view.php', ['id' => $courseid]),
        get_string('backtocourse', 'local_groupbulkops'),
        ['class' => 'btn btn-secondary mt-2']
    )
);

echo $OUTPUT->footer();
