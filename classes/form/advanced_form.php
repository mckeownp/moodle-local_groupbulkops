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
 * Advanced mode form for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/base_form.php');

/**
 * Advanced mode form: one "student,group" entry per line.
 */
class local_groupbulkops_advanced_form extends local_groupbulkops_base_form {
    /**
     * Form definition.
     */
    public function definition() {
        $mform    = $this->_form;
        $courseid = $this->_customdata['courseid'];

        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'mode', 'advanced');
        $mform->setType('mode', PARAM_ALPHA);

        // Student-Group list.
        $mform->addElement(
            'textarea',
            'studentgrouplist',
            get_string('studentgrouplist', 'local_groupbulkops'),
            ['rows' => 15, 'cols' => 60, 'style' => 'font-family:monospace']
        );
        $mform->setType('studentgrouplist', PARAM_RAW);
        $mform->addHelpButton('studentgrouplist', 'studentgrouplist', 'local_groupbulkops');
        $mform->addRule('studentgrouplist', null, 'required', null, 'client');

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
        if (empty(trim($data['studentgrouplist']))) {
            $errors['studentgrouplist'] = get_string('noentries', 'local_groupbulkops');
        }
        return $errors;
    }
}
