@local @local_groupbulkops
Feature: Advanced mode bulk group assignment
  In order to assign many students to many groups at once
  As a teacher
  I need to paste student,group pairs and process them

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

  Scenario: A teacher can add a single student to a group by idnumber
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      """
    And I press "Process"
    Then I should see "Done — 1 added, 0 removed, 0 skipped, 0 errors."
    And I should see "Added Sam Student (student1@example.com) to group"
    And the group "Tutorial-A" should exist in course "C1"
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"

  Scenario: A teacher can add a student to a group by email address
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      student2@example.com,Tutorial-A
      """
    And I press "Process"
    Then I should see "Done — 1 added, 0 removed, 0 skipped, 0 errors."
    And I should see "Added Ana Alpha (student2@example.com) to group"
    And the user "student2" should be a member of group "Tutorial-A" in course "C1"

  Scenario: A teacher can add multiple students to multiple groups in one submission
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      S1002,Tutorial-A
      S1003,Tutorial-B
      """
    And I press "Process"
    Then I should see "Done — 3 added, 0 removed, 0 skipped, 0 errors."
    And I should see "Created group: Tutorial-A"
    And I should see "Created group: Tutorial-B"
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"
    And the user "student2" should be a member of group "Tutorial-A" in course "C1"
    And the user "student3" should be a member of group "Tutorial-B" in course "C1"

  Scenario: A group that does not yet exist is created automatically
    Given the following "groups" exist:
      | name     | course | idnumber |
      | Existing | C1     | EX1      |
    And I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Existing
      S1002,Brand-New
      """
    And I press "Process"
    Then I should see "Created group: Brand-New"
    And I should not see "Created group: Existing"
    And the group "Brand-New" should exist in course "C1"
    And the user "student1" should be a member of group "Existing" in course "C1"
    And the user "student2" should be a member of group "Brand-New" in course "C1"

  Scenario: The results panel shows a green success entry for each student added
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001,Tutorial-A
      S1002,Tutorial-A
      """
    And I press "Process"
    Then "//div[contains(@class, 'list-group-item-success') and contains(., 'Added Sam Student (student1@example.com) to group')]" "xpath_element" should exist
    And "//div[contains(@class, 'list-group-item-success') and contains(., 'Added Ana Alpha (student2@example.com) to group')]" "xpath_element" should exist

  Scenario: A teacher can paste tab-separated columns copied from a spreadsheet
    Given I am on the "C1" "local_groupbulkops > Advanced mode" page logged in as "teacher1"
    When I set the field "Student–Group list" to multiline:
      """
      S1001	Tutorial-A
      S1002	Tutorial-A
      S1003	Group A, Stream 2
      """
    And I press "Process"
    Then I should see "Done — 3 added, 0 removed, 0 skipped, 0 errors."
    And the user "student1" should be a member of group "Tutorial-A" in course "C1"
    And the user "student2" should be a member of group "Tutorial-A" in course "C1"
    And the user "student3" should be a member of group "Group A, Stream 2" in course "C1"
