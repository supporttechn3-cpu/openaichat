@local_openaichat @javascript
Feature: Course chat widget
  In order to ask questions about a course
  As an enrolled user
  I need to see the OpenAI chat widget in course pages

  Scenario: Widget is available in a course
    Given the following "courses" exist:
      | fullname | shortname |
      | Biology  | BIO101    |
    And the following "users" exist:
      | username | firstname | lastname | email              |
      | student1 | Student   | One      | student@example.com |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | BIO101 | student |
    When I log in as "student1"
    And I am on "Biology" course homepage
    Then I should see "AI"
