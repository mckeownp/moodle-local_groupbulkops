@local @local_groupbulkops
Feature: Fast mode sync behaviour
  In order to keep a group's membership matching my student list
  As a teacher
  I need fast mode sync to remove unlisted members, and add-only mode to keep them

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |          |
      | student1 | Sam      | Student  | student1@example.com | S1001    |
      | student2 | Ana      | Alpha    | student2@example.com | S1002    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "groups" exist:
      | name       | course | idnumber |
      | Tutorial-A | C1     | TA       |
    And the following "group members" exist:
      | user     | group |
      | student2 | TA    |

  Scenario: With sync mode enabled, an existing member not in the list is removed
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      """
    And I set the field "Target group" to "Tutorial-A"
    And I set the field "Sync: remove unlisted students from listed groups" to "1"
    And I press "Process"
    Then I should see "Done — 1 added, 1 removed, 0 skipped, 0 errors."
    And I should see "Removed Ana Alpha (student2@example.com) from group"
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"
    And the user "student2" should not be a member of group "Tutorial-A" in course "C1"

  Scenario: With sync mode disabled, existing unlisted members are kept
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      """
    And I set the field "Target group" to "Tutorial-A"
    And I set the field "Add students to groups (keep existing members)" to "1"
    And I press "Process"
    Then I should see "Done — 1 added, 0 removed, 0 skipped, 0 errors."
    And I should not see "Removed"
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"
    And the user "student2" should be a member of group "Tutorial-A" in course "C1"

  Scenario: Validate previews a sync removal without making changes
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      """
    And I set the field "Target group" to "Tutorial-A"
    And I set the field "Sync: remove unlisted students from listed groups" to "1"
    And I press "Validate (dry run)"
    Then I should see "Validation preview"
    And I should see "Preview complete — 1 would be added, 1 would be removed, 0 would be skipped, 0 errors found."
    And I should see "Removed Ana Alpha (student2@example.com) from group"
    And the user "student1" should not be a member of group "Tutorial-A" in course "C1"
    And the user "student2" should be a member of group "Tutorial-A" in course "C1"
