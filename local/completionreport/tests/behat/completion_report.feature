@local @local_completionreport
Feature: User completion report
  As a site administrator
  I need to view the course completion status of any user
  So that I can monitor learner progress across the site

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                  |
      | admin1   | Admin     | User     | admin1@example.com     |
      | student1 | Alice     | Smith    | alice@example.com      |
      | student2 | Bob       | Jones    | bob@example.com        |
    And the following "courses" exist:
      | fullname        | shortname | enablecompletion |
      | Introduction    | INTRO     | 1                |
      | Advanced Topics | ADVANC    | 1                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | INTRO  | student |
      | student1 | ADVANC | student |
      | student2 | INTRO  | student |

  # ------------------------------------------------------------------ #
  # Access control
  # ------------------------------------------------------------------ #

  @javascript
  Scenario: Site administrator can access the completion report
    Given I log in as "admin"
    When I navigate to "Reports > User Completion Report" in site administration
    Then I should see "User Completion Report"
    And I should see "Select a user"

  @javascript
  Scenario: Non-admin user cannot access the completion report
    Given I log in as "student1"
    When I visit "/local/completionreport/index.php"
    Then I should see "Sorry, but you do not currently have permissions to do this"

  # ------------------------------------------------------------------ #
  # User selector (Step 1)
  # ------------------------------------------------------------------ #

  @javascript
  Scenario: The user selector lists all site users
    Given I log in as "admin"
    When I navigate to "Reports > User Completion Report" in site administration
    Then the "userid" select box should contain "Alice Smith"
    And the "userid" select box should contain "Bob Jones"

  @javascript
  Scenario: Guest user is not shown in the user selector
    Given I log in as "admin"
    When I navigate to "Reports > User Completion Report" in site administration
    Then the "userid" select box should not contain "Guest user"

  # ------------------------------------------------------------------ #
  # Completion table (Step 2)
  # ------------------------------------------------------------------ #

  @javascript
  Scenario: Report shows all enrolled courses for a selected user
    Given I log in as "admin"
    And I navigate to "Reports > User Completion Report" in site administration
    When I select "Alice Smith" from the "userid" singleselect
    And I press "View"
    Then I should see "Viewing completion report for: Alice Smith"
    And I should see "Introduction"
    And I should see "Advanced Topics"

  @javascript
  Scenario: Course name in the report is a link to the course page
    Given I log in as "admin"
    And I navigate to "Reports > User Completion Report" in site administration
    When I select "Alice Smith" from the "userid" singleselect
    And I press "View"
    Then the "Introduction" "link" should exist

  @javascript
  Scenario: Incomplete course shows "Not complete" with no date
    Given I log in as "admin"
    And I navigate to "Reports > User Completion Report" in site administration
    When I select "Alice Smith" from the "userid" singleselect
    And I press "View"
    Then I should see "Not complete"
    And I should not see a completion date for "Introduction"

  @javascript
  Scenario: Completed course shows "Complete" with a formatted date
    Given the course "Introduction" is marked complete for user "student1"
    And I log in as "admin"
    And I navigate to "Reports > User Completion Report" in site administration
    When I select "Alice Smith" from the "userid" singleselect
    And I press "View"
    Then I should see "Complete"
    And I should not see "Not complete" in the "Introduction" row

  @javascript
  Scenario: Courses are displayed sorted alphabetically by name
    Given I log in as "admin"
    And I navigate to "Reports > User Completion Report" in site administration
    When I select "Alice Smith" from the "userid" singleselect
    And I press "View"
    Then "Advanced Topics" should appear before "Introduction" in the completion table

  @javascript
  Scenario: User with no enrolments sees an informational message
    Given I log in as "admin"
    And the following "users" exist:
      | username | firstname | lastname | email               |
      | nobody   | No        | Courses  | nobody@example.com  |
    And I navigate to "Reports > User Completion Report" in site administration
    When I select "No Courses" from the "userid" singleselect
    And I press "View"
    Then I should see "This user is not enrolled in any courses."

  @javascript
  Scenario: Back link returns the administrator to the user list
    Given I log in as "admin"
    And I navigate to "Reports > User Completion Report" in site administration
    And I select "Alice Smith" from the "userid" singleselect
    And I press "View"
    When I follow "Back to user list"
    Then I should see "Select a user"
    And I should see "User Completion Report"

  @javascript
  Scenario: Report for a user enrolled in only one course shows only that course
    Given I log in as "admin"
    And I navigate to "Reports > User Completion Report" in site administration
    When I select "Bob Jones" from the "userid" singleselect
    And I press "View"
    Then I should see "Introduction"
    And I should not see "Advanced Topics"
