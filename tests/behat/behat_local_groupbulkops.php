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

// NOTE: no MOODLE_INTERNAL test here, this file is required by the Behat CLI.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Behat steps for local_groupbulkops.
 *
 * @package    local_groupbulkops
 * @category   test
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_groupbulkops extends behat_base {

    /**
     * Resolve page instance URLs for "I am on the ... page" steps.
     *
     * Recognised page types:
     * | pagetype                          | identifier      | description                       |
     * | local_groupbulkops > Advanced mode | course shortname| Bulk Group Operations page, advanced tab. |
     * | local_groupbulkops > Fast mode     | course shortname| Bulk Group Operations page, fast tab.     |
     *
     * @param string $type identifies which type of page this is, e.g. 'Advanced mode'.
     * @param string $identifier identifies the particular course, e.g. 'C1'.
     * @return moodle_url the URL of that page.
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        switch (strtolower($type)) {
            case 'advanced mode':
                return new moodle_url('/local/groupbulkops/index.php', [
                    'id'         => $this->get_course_id_by_identifier($identifier),
                    'activemode' => 'advanced',
                ]);
            case 'fast mode':
                return new moodle_url('/local/groupbulkops/index.php', [
                    'id'         => $this->get_course_id_by_identifier($identifier),
                    'activemode' => 'fast',
                ]);
            default:
                throw new Exception('Unrecognised local_groupbulkops page type "' . $type . '"');
        }
    }

    /**
     * Assert that a group with the given name exists in the given course.
     *
     * @Then /^the group "(?P<group_string>(?:[^"]|\\")*)" should exist in course "(?P<course_string>(?:[^"]|\\")*)"$/
     * @param string $groupname the group name.
     * @param string $courseidentifier course idnumber, shortname or fullname.
     */
    public function group_should_exist_in_course(string $groupname, string $courseidentifier): void {
        if (!$this->get_group_by_name($groupname, $courseidentifier)) {
            throw new ExpectationException(
                "Group '{$groupname}' does not exist in course '{$courseidentifier}'",
                $this->getSession()
            );
        }
    }

    /**
     * Assert that no group with the given name exists in the given course.
     *
     * @Then /^the group "(?P<group_string>(?:[^"]|\\")*)" should not exist in course "(?P<course_string>(?:[^"]|\\")*)"$/
     * @param string $groupname the group name.
     * @param string $courseidentifier course idnumber, shortname or fullname.
     */
    public function group_should_not_exist_in_course(string $groupname, string $courseidentifier): void {
        if ($this->get_group_by_name($groupname, $courseidentifier)) {
            throw new ExpectationException(
                "Group '{$groupname}' exists in course '{$courseidentifier}' but it should not",
                $this->getSession()
            );
        }
    }

    /**
     * Assert that a user is a member of a group.
     *
     * @Then /^the user "(?P<user_string>(?:[^"]|\\")*)" should be a member of group "(?P<group_string>(?:[^"]|\\")*)" in course "(?P<course_string>(?:[^"]|\\")*)"$/
     * @param string $username the username.
     * @param string $groupname the group name.
     * @param string $courseidentifier course idnumber, shortname or fullname.
     */
    public function user_should_be_member_of_group(
        string $username,
        string $groupname,
        string $courseidentifier
    ): void {
        if (!$this->is_group_member($username, $groupname, $courseidentifier)) {
            throw new ExpectationException(
                "User '{$username}' is not a member of group '{$groupname}' in course '{$courseidentifier}'",
                $this->getSession()
            );
        }
    }

    /**
     * Assert that a user is not a member of a group.
     *
     * @Then /^the user "(?P<user_string>(?:[^"]|\\")*)" should not be a member of group "(?P<group_string>(?:[^"]|\\")*)" in course "(?P<course_string>(?:[^"]|\\")*)"$/
     * @param string $username the username.
     * @param string $groupname the group name.
     * @param string $courseidentifier course idnumber, shortname or fullname.
     */
    public function user_should_not_be_member_of_group(
        string $username,
        string $groupname,
        string $courseidentifier
    ): void {
        if ($this->is_group_member($username, $groupname, $courseidentifier)) {
            throw new ExpectationException(
                "User '{$username}' is a member of group '{$groupname}' in course '{$courseidentifier}' but should not be",
                $this->getSession()
            );
        }
    }

    /**
     * Assert that the currently logged-in user is denied direct URL access to
     * the Bulk Group Operations page for the given course.
     *
     * Moodle's Behat hooks fail any step that leaves an exception page on
     * screen, so this step visits the URL, captures the page text, navigates
     * back to the site home to clear the error page, and only then asserts
     * that the permission error was shown.
     *
     * @Then /^the current user should be denied direct access to the Bulk Group Operations page in course "(?P<course_string>(?:[^"]|\\")*)"$/
     * @param string $courseidentifier course idnumber, shortname or fullname.
     */
    public function current_user_should_be_denied_bulk_group_operations_access(string $courseidentifier): void {
        $url = new moodle_url('/local/groupbulkops/index.php', [
            'id' => $this->get_course_id_by_identifier($courseidentifier),
        ]);

        $session = $this->getSession();
        $session->visit($this->locate_path($url->out_as_local_url(false)));
        $pagetext = $session->getPage()->getText();

        // Leave the exception page before asserting so the post-step
        // exception scan sees a clean page.
        $session->visit($this->locate_path('/'));

        if (strpos($pagetext, 'do not currently have permissions') === false) {
            throw new ExpectationException(
                'Expected a permission error when accessing the Bulk Group Operations page, but none was shown',
                $session
            );
        }
    }

    /**
     * Resolve a course identifier to an id, failing loudly if it cannot be found.
     *
     * @param string $identifier course idnumber, shortname or fullname.
     * @return int the course id.
     */
    protected function get_course_id_by_identifier(string $identifier): int {
        $courseid = $this->get_course_id($identifier);
        if (!$courseid) {
            throw new Exception("Course '{$identifier}' not found");
        }
        return (int) $courseid;
    }

    /**
     * Fetch a group record by name within a course, or null.
     *
     * @param string $groupname the group name.
     * @param string $courseidentifier course idnumber, shortname or fullname.
     * @return stdClass|null the group record or null if it does not exist.
     */
    protected function get_group_by_name(string $groupname, string $courseidentifier): ?stdClass {
        global $DB;
        $courseid = $this->get_course_id_by_identifier($courseidentifier);
        $group = $DB->get_record('groups', ['courseid' => $courseid, 'name' => $groupname]);
        return $group ?: null;
    }

    /**
     * Whether the given user is a member of the given group.
     *
     * The group must exist; use the group existence steps to assert a group
     * was (or was not) created.
     *
     * @param string $username the username.
     * @param string $groupname the group name.
     * @param string $courseidentifier course idnumber, shortname or fullname.
     * @return bool true if the user is a member.
     */
    protected function is_group_member(string $username, string $groupname, string $courseidentifier): bool {
        global $DB;

        $group = $this->get_group_by_name($groupname, $courseidentifier);
        if (!$group) {
            throw new Exception(
                "Group '{$groupname}' does not exist in course '{$courseidentifier}'"
            );
        }
        $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);

        return $DB->record_exists('groups_members', ['groupid' => $group->id, 'userid' => $userid]);
    }
}
