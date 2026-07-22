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
 * Fast mode form for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/base_form.php');

/**
 * Fast mode form: a list of students → one group (existing or new).
 */
class local_groupbulkops_fast_form extends local_groupbulkops_base_form {
    /**
     * Form definition.
     */
    public function definition() {
        $mform    = $this->_form;
        $courseid = $this->_customdata['courseid'];
        $groups   = $this->_customdata['groups'];

        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'mode', 'fast');
        $mform->setType('mode', PARAM_ALPHA);

        // Student list.
        $mform->addElement(
            'textarea',
            'studentlist',
            get_string('studentlist', 'local_groupbulkops'),
            ['rows' => 10, 'cols' => 60, 'style' => 'font-family:monospace']
        );
        $mform->setType('studentlist', PARAM_RAW);
        $mform->addHelpButton('studentlist', 'studentlist', 'local_groupbulkops');
        $mform->addRule('studentlist', null, 'required', null, 'client');

        // Existing group selector.
        $groupoptions = [0 => get_string('choosedots')];
        foreach ($groups as $gid => $gname) {
            $groupoptions[$gid] = $gname;
        }
        $mform->addElement(
            'select',
            'existinggroup',
            get_string('targetgroup', 'local_groupbulkops'),
            $groupoptions
        );
        $mform->addHelpButton('existinggroup', 'targetgroup', 'local_groupbulkops');

        // OR new group name.
        $mform->addElement(
            'text',
            'newgroupname',
            get_string('newgroupname', 'local_groupbulkops'),
            ['size' => 40]
        );
        $mform->setType('newgroupname', PARAM_TEXT);
        $mform->addHelpButton('newgroupname', 'newgroupname', 'local_groupbulkops');

        // Sync mode.
        $this->add_sync_mode_selector();

        // Buttons: Validate + Process.
        $this->add_validate_process_buttons();
    }

    /**
     * Form validation.
     *
     * @param array $data submitted form data.
     * @param array $files submitted files.
     * @return array of error messages keyed by element name.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty(trim($data['studentlist']))) {
            $errors['studentlist'] = get_string('noentries', 'local_groupbulkops');
        }
        $hasexisting = !empty($data['existinggroup']) && $data['existinggroup'] != 0;
        $hasnew      = !empty(trim($data['newgroupname'] ?? ''));
        if (!$hasexisting && !$hasnew) {
            $errors['newgroupname'] = get_string('nogroupselected', 'local_groupbulkops');
        }
        return $errors;
    }
}
