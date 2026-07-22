@local @local_groupbulkops
Feature: Advanced mode validation dry run
  In order to check my list before making changes
  As a teacher
  I need the Validate button to preview the outcome without touching the database

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |          |
      | student1 | Sam       | Student  | student1@example.com | S1001    |
      | student2 | Ana       | Alpha    | student2@example.com | S1002    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "groups" exist:
      | name       | course | idnumber |
      | Tutorial-A | C1     | TA       |

  Scenario: Clicking Validate shows the preview panel with a dry run notice
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      """
    And I press "Validate (dry run)"
    Then I should see "Validation preview"
    And I should see "This is a dry run — no changes have been made"
    And I should see "Preview complete — 1 would be added, 0 would be removed, 0 would be skipped, 0 errors found."

  Scenario: Validate does not actually add students or create groups
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      S1002,Ghost-Group
      """
    And I press "Validate (dry run)"
    Then I should see "Validation preview"
    And I should see "Created group: Ghost-Group"
    And the user "student1" should not be a member of group "Tutorial-A" in course "C1"
    And the group "Ghost-Group" should not exist in course "C1"

  Scenario: Validate flags an unknown idnumber as an error with a line badge
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      NOPE999,Tutorial-A
      """
    And I press "Validate (dry run)"
    Then I should see "User not found: NOPE999"
    And "//div[contains(@class, 'list-group-item-danger') and contains(., 'Line 2') and contains(., 'User not found: NOPE999')]" "xpath_element" should exist
    And I should see "Preview complete — 1 would be added, 0 would be removed, 0 would be skipped, 1 errors found."

  Scenario: Validate flags a line missing the group name as invalid
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      student2@example.com
      """
    And I press "Validate (dry run)"
    Then I should see "Skipped invalid line (expected student,group): student2@example.com"
    And "//div[contains(@class, 'list-group-item-danger') and contains(., 'Line 2') and contains(., 'Skipped invalid line')]" "xpath_element" should exist

  Scenario: After a successful validate, clicking Process applies the changes
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      """
    And I press "Validate (dry run)"
    Then I should see "Validation preview"
    And the user "student1" should not be a member of group "Tutorial-A" in course "C1"
    When I press "Process"
    Then I should see "Done — 1 added, 0 removed, 0 skipped, 0 errors."
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"
