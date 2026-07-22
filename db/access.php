<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Capability definitions for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'local/groupbulkops:use' => [
        'captype'      => 'write',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes'   => [
            'editingteacher' => CAP_ALLOW,
            'manager'        => CAP_ALLOW,
        ],
    ],
];
