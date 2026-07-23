@local @local_groupbulkops
Feature: Fast mode bulk group assignment
  In order to quickly add a list of students to one group
  As a teacher
  I need to paste student identifiers and pick or create a target group

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |          |
      | student1 | Sam       | Student  | student1@example.com | S1001    |
      | student2 | Ana       | Alpha    | student2@example.com | S1002    |
      | student3 | Bob       | Beta     | student3@example.com | S1003    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
    And the following "groups" exist:
      | name       | course | idnumber |
      | Tutorial-A | C1     | TA       |

  Scenario: A teacher can select an existing group and add students to it
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      student2@example.com
      """
    And I set the field "Target group" to "Tutorial-A"
    And I press "Process"
    Then I should see "Done — 2 added, 0 removed, 0 skipped, 0 errors."
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"
    And the user "student2" should be a member of group "Tutorial-A" in course "C1"

  Scenario: A teacher can enter a new group name and it is created with the students added
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      """
    And I set the field "Create new group (leave blank to use selection above)" to "Lab-Group-1"
    And I press "Process"
    Then I should see "Created group: Lab-Group-1"
    And the group "Lab-Group-1" should exist in course "C1"
    And the user "student1" should be a member of group "Lab-Group-1" in course "C1"

  Scenario: The results panel shows correct counts in the summary line
    Given the following "group members" exist:
      | user     | group |
      | student3 | TA    |
    And I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      S1002
      S1003
      """
    And I set the field "Target group" to "Tutorial-A"
    And I press "Process"
    Then I should see "Done — 2 added, 0 removed, 1 skipped, 0 errors."
    And I should see "Bob Beta (student3@example.com) was already in group"

  Scenario: A comma-separated line uses only the first column as the student identifier
    Given the following "users" exist:
      | username | firstname | lastname | email         | idnumber |
      | student4 | Bingle    | Bonk     | bbk@email.com | 2345234  |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student4 | C1     | student |
    And I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      2345234,Bingle,Bonk,bbk@email.com
      """
    And I set the field "Target group" to "Tutorial-A"
    And I press "Process"
    Then I should see "Done — 1 added, 0 removed, 0 skipped, 0 errors."
    And the user "student4" should be a member of group "Tutorial-A" in course "C1"

  Scenario: A tab-separated line uses only the first column, even when later columns contain commas
    Given the following "users" exist:
      | username | firstname | lastname | email         | idnumber |
      | student4 | Bingle    | Bonk     | bbk@email.com | 2345234  |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student4 | C1     | student |
    And I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      2345234	Bonk, Bingle	bbk@email.com
      """
    And I set the field "Target group" to "Tutorial-A"
    And I press "Process"
    Then I should see "Done — 1 added, 0 removed, 0 skipped, 0 errors."
    And the user "student4" should be a member of group "Tutorial-A" in course "C1"

  Scenario: An email identifier followed by extra comma-separated columns is still recognised, with whitespace trimmed
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001 , Sam, Student
      student2@example.com , Ana Alpha
      """
    And I set the field "Target group" to "Tutorial-A"
    And I press "Process"
    Then I should see "Done — 2 added, 0 removed, 0 skipped, 0 errors."
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"
    And the user "student2" should be a member of group "Tutorial-A" in course "C1"

  Scenario: The populate button fills the student list from the target group's current members
    Given the following "group members" exist:
      | user     | group |
      | student1 | TA    |
    And I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Target group" to "Tutorial-A"
    And I press "Populate list with current members ↓"
    Then the field "Student list" matches value "S1001,Sam,Student,student1@example.com"

  Scenario: Clicking the populate button without a target group shows a message
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I press "Populate list with current members ↓"
    Then I should see "Please select an existing group to populate from."
