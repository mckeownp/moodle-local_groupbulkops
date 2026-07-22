@local @local_groupbulkops
Feature: Student identifier lookup precedence
  In order to safely use institutional student IDs
  As a teacher
  I need numeric identifiers to resolve via idnumber before the internal database id

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    # The admin account always has internal database id 2 on a fresh Moodle
    # site, so idnumber "2" collides with it: a wrong lookup order would
    # resolve "2" to the (unenrolled) admin instead of Sam Student.
    And the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |          |
      | student1 | Sam       | Student  | student1@example.com | 2        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |

  Scenario: A numeric identifier resolves via idnumber, not the internal database id
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      2,Tutorial-A
      """
    And I press "Process"
    Then I should see "Done — 1 added, 0 removed, 0 skipped, 0 errors."
    And I should see "Added Sam Student (student1@example.com) to group"
    And I should not see "Admin User"
    And I should not see "is not enrolled in this course"
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"
