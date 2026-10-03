@local @local_slxdhelpdesk
Feature: Ask for support with a form that creates a help desk ticket
  In order to get help even when I cannot log in
  As a visitor or a logged-in user
  I need to send a support request and get its ticket number

  Background:
    Given the following config values are set as admin:
      | supportemail | support@example.com |
    And the following config values are set as admin:
      | enabled  | 1       | local_slxdhelpdesk |
      | simulate | success | local_slxdhelpdesk |
      | mintime  | 0       | local_slxdhelpdesk |
    And the following "users" exist:
      | username | firstname | lastname | email            |
      | learner1 | Luis      | García   | luis@example.com |

  @javascript @accessibility
  Scenario: A visitor who is not logged in sends a request
    Given I visit "/local/slxdhelpdesk/index.php"
    And the page should meet accessibility standards
    When I set the following fields to these values:
      | Full name     | Ana Pérez                                |
      | Email address | ana@example.com                          |
      | Query type    | I cannot log in                          |
      | Subject       | The password reset email does not arrive |
      | Description   | I asked for a new password an hour ago.  |
    And I press "Send"
    Then I should see "Your request has been sent"
    And I should see "Ticket number: 31001"
    And I should see "ana@example.com"
    And the page should meet accessibility standards

  Scenario: A logged-in user sends a request with the name and email of the account
    Given I log in as "learner1"
    And I visit "/local/slxdhelpdesk/index.php"
    And I should see "Luis García"
    And I should see "luis@example.com"
    And "Full name" "field" should not exist
    And "Email address" "field" should not exist
    When I set the following fields to these values:
      | Query type  | Certificate                       |
      | Subject     | My certificate has a wrong name   |
      | Description | My last name has a spelling error. |
    And I press "Send"
    Then I should see "Your request has been sent"
    And I should see "Ticket number: 31001"
    And I should see "luis@example.com"

  Scenario: The visitor gets an alternative when the ticket cannot be created
    Given the following config values are set as admin:
      | simulate | error | local_slxdhelpdesk |
    And I visit "/local/slxdhelpdesk/index.php"
    When I set the following fields to these values:
      | Full name     | Ana Pérez       |
      | Email address | ana@example.com |
      | Query type    | Other           |
      | Subject       | A question      |
      | Description   | Some details.   |
    And I press "Send"
    Then I should see "Your request could not be sent. Please try again in a few minutes."
    And I should see "support@example.com"
    And the field "Subject" matches value "A question"

  Scenario: The visitor must give a valid email address and send the form at human speed
    Given the following config values are set as admin:
      | mintime | 120 | local_slxdhelpdesk |
    And I visit "/local/slxdhelpdesk/index.php"
    When I set the following fields to these values:
      | Full name     | Ana Pérez     |
      | Email address | not-an-email  |
      | Query type    | Enrolment     |
      | Subject       | A question    |
      | Description   | Some details. |
    And I press "Send"
    Then I should see "Invalid email address"
    And I set the field "Email address" to "ana@example.com"
    And I press "Send"
    And I should see "The form was sent too quickly"
    And I should not see "Your request has been sent"

  Scenario: The form is not available when it is disabled
    Given the following config values are set as admin:
      | enabled | 0 | local_slxdhelpdesk |
    When I visit "/local/slxdhelpdesk/index.php"
    Then I should see "The support form is not available at the moment."
    And I should see "support@example.com"
    And "Send" "button" should not exist
