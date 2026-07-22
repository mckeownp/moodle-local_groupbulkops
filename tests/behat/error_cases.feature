@local @local_groupbulkops
Feature: Bulk Group Operations error handling
  In order to trust the tool with bulk changes
  As a teacher
  I need clear errors for unknown users, unenrolled users and incomplete forms

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |          |
      | student1 | Sam       | Student  | student1@example.com | S1001    |
      | outsider | Olivia    | Out      | outsider@example.com | S9999    |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "groups" exist:
      | name       | course | idnumber |
      | Tutorial-A | C1     | TA       |

  Scenario: A student identifier matching no user shows a red User not found error
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      NOSUCHUSER,Tutorial-A
      """
    And I press "Process"
    Then I should see "Done — 1 added, 0 removed, 0 skipped, 1 errors."
    And "//div[contains(@class, 'list-group-item-danger') and contains(., 'User not found: NOSUCHUSER')]" "xpath_element" should exist

  Scenario: A student not enrolled in the course shows an amber warning and is skipped
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      S9999,Tutorial-A
      """
    And I press "Process"
    Then I should see "Done — 1 added, 0 removed, 1 skipped, 0 errors."
    And I should see "Olivia Out is not enrolled in this course"
    And "//div[contains(@class, 'list-group-item-warning') and contains(., 'Olivia Out')]" "xpath_element" should exist
    And the user "outsider" should not be a member of group "Tutorial-A" in course "C1"

  @javascript
  Scenario: Submitting an empty list shows a client-side validation error
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I press "Process"
    Then I should see "You must supply a value here."

  Scenario: Fast mode with no group selected or entered shows a validation error
    Given I am on the "C1" "local_groupbulkops > Fast mode" page logged in as "teacher1"
    When I set the field "Student list" to multiline:
      """
      S1001
      """
    And I press "Process"
    Then I should see "Please select an existing group or enter a new group name."
    And the user "student1" should not be a member of group "Tutorial-A" in course "C1"
