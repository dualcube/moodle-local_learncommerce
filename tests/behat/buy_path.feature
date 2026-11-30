@local @local_learncommerce
Feature: Learners reach a store course's product page instead of the enrolment page
  In order to buy a course I found
  As a learner
  I need opening the course to take me to its product page

  Background:
    Given the following "courses" exist:
      | fullname          | shortname |
      | Sold course       | SOLD      |
      | Not sold course   | FREE      |
    And the following "local_learncommerce > products" exist:
      | course | price |
      | SOLD   | 49    |
    And the following "users" exist:
      | username | firstname | lastname |
      | buyer    | Bea       | Buyer    |
      | student  | Sam       | Student  |
      | teacher  | Tia       | Teacher  |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | student | SOLD   | student        |
      | teacher | SOLD   | editingteacher |

  Scenario: A learner who is not enrolled sees the product page
    When I log in as "buyer"
    And I am on "Sold course" course homepage
    Then I should see "Buy now"
    And I should see "Sold course"

  Scenario: Enrolled learners and teachers are not redirected
    When I log in as "student"
    And I am on "Sold course" course homepage
    Then I should not see "Buy now"
    And I log out
    And I log in as "teacher"
    And I am on "Sold course" course homepage
    And I should not see "Buy now"

  Scenario: The redirect can be turned off
    Given the following config values are set as admin:
      | config          | value | plugin              |
      | productredirect | 0     | local_learncommerce |
    When I log in as "buyer"
    And I am on "Sold course" course homepage
    Then I should not see "Buy now"
