@local @local_groupbulkops
Feature: Bulk Group Operations access and navigation
  In order to bulk manage course groups
  As a teacher
  I need to reach the Bulk Group Operations from the course navigation, while students must not

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |

  Scenario: A teacher can see and follow the Bulk Group Operations link in the course navigation
    Given I am on the "C1" "Course" page logged in as "teacher1"
    Then "Bulk Group Operations" "link" should exist
    When I follow "Bulk Group Operations"
    Then I should see "Bulk Group Operations"

  Scenario: A student cannot see the Bulk Group Operations link in the course navigation
    Given I am on the "C1" "Course" page logged in as "student1"
    Then "Bulk Group Operations" "link" should not exist

  Scenario: A student cannot access the Bulk Group Operations page directly by URL
    Given I log in as "student1"
    Then the current user should be denied direct access to the Bulk Group Operations page in course "C1"

  Scenario: The Bulk Group Operations page loads with both mode tabs visible
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    Then I should see "Bulk Group Operations"
    And I should see "Advanced mode (student,group per line)"
    And I should see "Fast mode (students → one group)"
    And "Student–Group list" "field" should exist
