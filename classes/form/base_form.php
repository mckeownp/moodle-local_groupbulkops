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
 * Base form for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Base form with the elements shared by both modes.
 */
abstract class local_groupbulkops_base_form extends moodleform {
    /**
     * Add the sync mode radio selector (add-only vs sync).
     *
     * @param string $helpidentifier lang string identifier (plus its
     *               '_help' counterpart) for the help icon, so each mode can
     *               show wording specific to its own single-group vs
     *               multi-group behaviour.
     */
    protected function add_sync_mode_selector(string $helpidentifier = 'syncmode'): void {
        $mform = $this->_form;

        $radioarray   = [];
        $radioarray[] = $mform->createElement(
            'radio',
            'syncmode',
            '',
            get_string('addonly', 'local_groupbulkops'),
            0
        );
        $radioarray[] = $mform->createElement(
            'radio',
            'syncmode',
            '',
            get_string('syncgroups', 'local_groupbulkops'),
            1
        );
        $mform->addGroup(
            $radioarray,
            'syncmodegroup',
            get_string('syncmode', 'local_groupbulkops'),
            ['<br>'],
            false
        );
        $mform->addHelpButton('syncmodegroup', $helpidentifier, 'local_groupbulkops');
        $mform->setDefault('syncmode', 0);
    }

    /**
     * Add the Validate + Process + Cancel button bar.
     */
    protected function add_validate_process_buttons(): void {
        $mform = $this->_form;

        $buttonarray = [];
        $buttonarray[] = $mform->createElement(
            'submit',
            'validatebtn',
            get_string('validate', 'local_groupbulkops'),
            ['class' => 'btn btn-secondary']
        );
        $buttonarray[] = $mform->createElement(
            'submit',
            'submitbtn',
            get_string('process', 'local_groupbulkops'),
            ['class' => 'btn btn-primary']
        );
        $buttonarray[] = $mform->createElement(
            'cancel',
            'cancelbtn',
            get_string('cancel')
        );
        $mform->addGroup($buttonarray, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * Check whether the Validate button (not Process) was clicked.
     *
     * @return bool
     */
    public function is_validate(): bool {
        return optional_param('validatebtn', false, PARAM_RAW) !== false;
    }
}
