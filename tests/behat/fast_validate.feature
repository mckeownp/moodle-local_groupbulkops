@local @local_groupbulkops
Feature: Fast mode validation dry run
  In order to check my student list before making changes
  As a teacher
  I need the Validate button in fast mode to preview without touching the database

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |          |
      | student1 | Sam       | Student  | student1@example.com | S1001    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "groups" exist:
      | name       | course | idnumber |
      | Tutorial-A | C1     | TA       |

  Scenario: Clicking Validate previews additions without making changes
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      """
    And I set the field "Target group" to "Tutorial-A"
    And I press "Validate (dry run)"
    Then I should see "Validation preview"
    And I should see "This is a dry run — no changes have been made"
    And I should see "Preview complete — 1 would be added, 0 would be removed, 0 would be skipped, 0 errors found."
    And the user "student1" should not be a member of group "Tutorial-A" in course "C1"

  Scenario: Validate flags an unknown student identifier as an error
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      GHOST42
      """
    And I set the field "Target group" to "Tutorial-A"
    And I press "Validate (dry run)"
    Then I should see "User not found: GHOST42"
    And "//div[contains(@class, 'list-group-item-danger') and contains(., 'Line 2') and contains(., 'User not found: GHOST42')]" "xpath_element" should exist
    And I should see "Preview complete — 1 would be added, 0 would be removed, 0 would be skipped, 1 errors found."
