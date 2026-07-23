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
 * Unit tests for local_groupbulkops\processor.
 *
 * These target fine-grained parsing/lookup edge cases and exact log/counter
 * shapes that are impractical to enumerate one-by-one through the Behat
 * suite (see tests/behat), which already covers end-to-end UI behaviour for
 * the common cases.
 *
 * @package    local_groupbulkops
 * @copyright  2026 Paul McKeown
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_groupbulkops;

/**
 * Unit tests for local_groupbulkops\processor.
 *
 * @group local_groupbulkops
 * @covers \local_groupbulkops\processor
 */
final class processor_test extends \advanced_testcase {
    /**
     * Invoke a protected/private method on an object via reflection.
     *
     * @param object $object the object to invoke the method on.
     * @param string $method the method name.
     * @param array  $args   positional arguments to pass.
     * @return mixed the method's return value.
     */
    protected function invoke_protected(object $object, string $method, array $args = []) {
        $ref = new \ReflectionMethod($object, $method);
        $ref->setAccessible(true);
        return $ref->invoke($object, ...$args);
    }

    // Parsing edge cases: get_first_element() comma/tab delimiter handling.

    public function test_get_first_element_returns_whole_line_when_no_delimiter(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $proc = new processor($course->id);

        $this->assertSame('S1001', $this->invoke_protected($proc, 'get_first_element', ['S1001']));
    }

    public function test_get_first_element_uses_first_comma_column(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $proc = new processor($course->id);

        $this->assertSame(
            '2345234',
            $this->invoke_protected($proc, 'get_first_element', ['2345234,Bingle,Bonk,bbk@email.com'])
        );
    }

    public function test_get_first_element_tab_takes_precedence_over_comma(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $proc = new processor($course->id);

        $this->assertSame(
            '2345234',
            $this->invoke_protected($proc, 'get_first_element', ["2345234\tBonk, Bingle\tbbk@email.com"])
        );
    }

    public function test_get_first_element_respects_csv_quoting_around_first_field(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $proc = new processor($course->id);

        // A quoted first field may itself contain a comma without being split.
        $this->assertSame(
            'Bonk, Bingle',
            $this->invoke_protected($proc, 'get_first_element', ['"Bonk, Bingle",bbk@email.com'])
        );
    }

    public function test_get_first_element_trims_whitespace_around_delimiter(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $proc = new processor($course->id);

        $this->assertSame('S1001', $this->invoke_protected($proc, 'get_first_element', ['  S1001 , Sam, Student ']));
    }

    public function test_get_first_element_line_that_is_only_a_delimiter_is_empty(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $proc = new processor($course->id);

        $this->assertSame('', $this->invoke_protected($proc, 'get_first_element', [',']));
        $this->assertSame('', $this->invoke_protected($proc, 'get_first_element', ["\t"]));
    }

    // Lookup edge cases: resolve_user() identifier precedence.

    public function test_resolve_user_returns_null_for_identifier_matching_nothing(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $proc = new processor($course->id);

        $this->assertNull($this->invoke_protected($proc, 'resolve_user', ['no-such-identifier']));
    }

    public function test_resolve_user_does_not_match_a_deleted_user(): void {
        $this->resetAfterTest();
        global $DB;
        $course = self::getDataGenerator()->create_course();
        $user = self::getDataGenerator()->create_user(['idnumber' => 'DEL1']);

        // Flip the deleted flag directly: we're isolating the resolve_user()
        // query condition, not exercising the full user-deletion process.
        $DB->set_field('user', 'deleted', 1, ['id' => $user->id]);

        $proc = new processor($course->id);
        $this->assertNull($this->invoke_protected($proc, 'resolve_user', ['DEL1']));
    }

    public function test_resolve_user_prefers_idnumber_over_internal_user_id(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $other = self::getDataGenerator()->create_user();
        $target = self::getDataGenerator()->create_user(['idnumber' => (string)$other->id]);

        $proc = new processor($course->id);
        $resolved = $this->invoke_protected($proc, 'resolve_user', [(string)$other->id]);

        $this->assertNotNull($resolved);
        $this->assertSame($target->id, $resolved->id);
    }

    // End-to-end log/counter shapes: process_fast() and process_advanced().

    public function test_process_fast_already_member_is_logged_as_secondary_and_skipped(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        $student = self::getDataGenerator()->create_user(['idnumber' => 'S1001']);
        self::getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $student->id]);

        $proc = new processor($course->id);
        $proc->process_fast('S1001', $group->id, '', false);

        $this->assertSame(0, $proc->added);
        $this->assertSame(1, $proc->skipped);
        $this->assertCount(1, $proc->log);
        $this->assertSame('secondary', $proc->log[0]['type']);
        $this->assertSame(1, $proc->log[0]['line']);
    }

    public function test_process_fast_unknown_identifier_is_logged_as_danger_error(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);

        $proc = new processor($course->id);
        $proc->process_fast('GHOST1', $group->id, '', false);

        $this->assertSame(0, $proc->added);
        $this->assertSame(1, $proc->errors);
        $this->assertCount(1, $proc->log);
        $this->assertSame('danger', $proc->log[0]['type']);
        $this->assertStringContainsString('GHOST1', $proc->log[0]['msg']);
    }

    public function test_process_fast_sync_removes_a_stale_member_left_after_unenrolment(): void {
        $this->resetAfterTest();
        global $DB;
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);

        $keep = self::getDataGenerator()->create_user(['idnumber' => 'S1001']);
        self::getDataGenerator()->enrol_user($keep->id, $course->id, 'student');

        // Moodle's group and enrolment APIs prevent this state from arising
        // normally: groups_add_member() refuses to add a non-enrolled user,
        // and enrol_plugin::unenrol_user() (lib/enrollib.php) purges all group
        // memberships for a user's last enrolment in a course. It can still
        // occur from external data (direct DB import, migration, another
        // plugin writing straight into groups_members), so that state is
        // reproduced here by deleting the enrolment record directly,
        // bypassing unenrol_user()'s cleanup, rather than going through the
        // enrolment API as an ordinary "ex-student" would.
        $former = self::getDataGenerator()->create_user(['idnumber' => 'S9999']);
        self::getDataGenerator()->enrol_user($former->id, $course->id, 'student');
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $former->id]);

        $manualinstance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
        $DB->delete_records('user_enrolments', ['enrolid' => $manualinstance->id, 'userid' => $former->id]);
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $former->id));
        $this->assertTrue(groups_is_member($group->id, $former->id));

        $proc = new processor($course->id);
        $proc->process_fast('S1001', $group->id, '', true);

        $this->assertSame(1, $proc->added);
        $this->assertSame(1, $proc->removed);
        $this->assertTrue(groups_is_member($group->id, $keep->id));
        $this->assertFalse(groups_is_member($group->id, $former->id));
    }

    public function test_process_fast_dry_run_counts_match_live_run_counts_for_identical_input(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        $student = self::getDataGenerator()->create_user(['idnumber' => 'S1001']);
        self::getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        $dryrun = new processor($course->id, true);
        $dryrun->process_fast('S1001', $group->id, '', false);

        $live = new processor($course->id, false);
        $live->process_fast('S1001', $group->id, '', false);

        $this->assertSame($dryrun->added, $live->added);
        $this->assertSame($dryrun->skipped, $live->skipped);
        $this->assertSame($dryrun->errors, $live->errors);
        $this->assertSame(1, $live->added);
        $this->assertTrue(groups_is_member($group->id, $student->id));
    }

    public function test_process_advanced_comma_delimited_group_name_may_itself_contain_a_comma(): void {
        $this->resetAfterTest();
        global $DB;
        $course = self::getDataGenerator()->create_course();
        $student = self::getDataGenerator()->create_user(['idnumber' => 'S1001']);
        self::getDataGenerator()->enrol_user($student->id, $course->id, 'student');

        // Using explode(..., 2) keeps everything after the first comma
        // together, so a comma-delimited line's group name may safely
        // contain commas too (not just tab-delimited lines).
        $proc = new processor($course->id);
        $proc->process_advanced('S1001,Group A, Stream 2', false);

        $this->assertSame(1, $proc->added);
        $group = $DB->get_record('groups', ['courseid' => $course->id, 'name' => 'Group A, Stream 2']);
        $this->assertNotFalse($group);
        $this->assertTrue(groups_is_member($group->id, $student->id));
    }

    // Populating the fast-mode list from a group: get_group_roster().

    public function test_get_group_roster_uses_idnumber_for_all_when_every_member_has_one(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        $a = self::getDataGenerator()->create_user([
            'idnumber' => 'S1001', 'firstname' => 'Sam', 'lastname' => 'Student', 'email' => 'student1@example.com',
        ]);
        $b = self::getDataGenerator()->create_user([
            'idnumber' => 'S1002', 'firstname' => 'Ana', 'lastname' => 'Alpha', 'email' => 'student2@example.com',
        ]);
        self::getDataGenerator()->enrol_user($a->id, $course->id, 'student');
        self::getDataGenerator()->enrol_user($b->id, $course->id, 'student');
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $a->id]);
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $b->id]);

        $proc = new processor($course->id);
        $roster = $proc->get_group_roster($group->id);

        $this->assertSame(
            "S1002,Ana,Alpha,student2@example.com\nS1001,Sam,Student,student1@example.com",
            $roster
        );
    }

    public function test_get_group_roster_uses_email_for_all_when_idnumber_is_missing_for_one_member(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        $withid = self::getDataGenerator()->create_user([
            'idnumber' => 'S1001', 'firstname' => 'Sam', 'lastname' => 'Student', 'email' => 'student1@example.com',
        ]);
        $noid = self::getDataGenerator()->create_user([
            'idnumber' => '', 'firstname' => 'Ana', 'lastname' => 'Alpha', 'email' => 'student2@example.com',
        ]);
        self::getDataGenerator()->enrol_user($withid->id, $course->id, 'student');
        self::getDataGenerator()->enrol_user($noid->id, $course->id, 'student');
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $withid->id]);
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $noid->id]);

        $proc = new processor($course->id);
        $roster = $proc->get_group_roster($group->id);

        // Not every member has an idnumber, but every member has an email,
        // so email is used as the identifier for all — including the member
        // who does have an idnumber, which is then simply not shown at all.
        $this->assertSame(
            "student2@example.com,Ana,Alpha\nstudent1@example.com,Sam,Student",
            $roster
        );
    }

    public function test_get_group_roster_falls_back_per_member_when_mixed(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        $idonly = self::getDataGenerator()->create_user([
            'idnumber' => 'S1001', 'firstname' => 'Sam', 'lastname' => 'Student', 'email' => '',
        ]);
        $emailonly = self::getDataGenerator()->create_user([
            'idnumber' => '', 'firstname' => 'Ana', 'lastname' => 'Alpha', 'email' => 'student2@example.com',
        ]);
        $neither = self::getDataGenerator()->create_user([
            'idnumber' => '', 'firstname' => 'Bob', 'lastname' => 'Beta', 'email' => '',
        ]);
        foreach ([$idonly, $emailonly, $neither] as $user) {
            self::getDataGenerator()->enrol_user($user->id, $course->id, 'student');
            self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
        }

        $proc = new processor($course->id);
        $roster = $proc->get_group_roster($group->id);

        // Not every member has an idnumber and not every member has an
        // email, so each member's line is decided individually. The
        // placeholder is quoted because it contains spaces (as fputcsv
        // quotes any field containing a space, not just the delimiter).
        $this->assertSame(
            'student2@example.com,Ana,Alpha' . "\n"
                . '"' . get_string('noidoremail', 'local_groupbulkops') . '",Bob,Beta' . "\n"
                . 'S1001,Sam,Student',
            $roster
        );
    }

    public function test_get_group_roster_placeholder_line_has_no_trailing_comma(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        $emailonly = self::getDataGenerator()->create_user([
            'idnumber' => '', 'firstname' => 'Ana', 'lastname' => 'Alpha', 'email' => 'student2@example.com',
        ]);
        $neither = self::getDataGenerator()->create_user([
            'idnumber' => '', 'firstname' => 'Bob', 'lastname' => 'Beta', 'email' => '',
        ]);
        self::getDataGenerator()->enrol_user($emailonly->id, $course->id, 'student');
        self::getDataGenerator()->enrol_user($neither->id, $course->id, 'student');
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $emailonly->id]);
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $neither->id]);

        $proc = new processor($course->id);
        $roster = $proc->get_group_roster($group->id);
        $lines = explode("\n", $roster);

        $this->assertContains('"' . get_string('noidoremail', 'local_groupbulkops') . '",Bob,Beta', $lines);
    }

    public function test_get_group_roster_quotes_a_field_containing_a_comma(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        $user = self::getDataGenerator()->create_user([
            'idnumber' => 'S1001', 'firstname' => 'Sam', 'lastname' => 'Smith, Jr', 'email' => 'student1@example.com',
        ]);
        self::getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);

        $proc = new processor($course->id);
        $roster = $proc->get_group_roster($group->id);

        $this->assertSame('S1001,Sam,"Smith, Jr",student1@example.com', $roster);
    }

    public function test_get_group_roster_returns_empty_string_for_empty_group(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);

        $proc = new processor($course->id);
        $this->assertSame('', $proc->get_group_roster($group->id));
    }

    public function test_get_group_roster_returns_empty_string_for_a_group_in_another_course(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $othercourse = self::getDataGenerator()->create_course();
        $othergroup = self::getDataGenerator()->create_group(['courseid' => $othercourse->id]);

        $proc = new processor($course->id);
        $this->assertSame('', $proc->get_group_roster($othergroup->id));
    }
}
