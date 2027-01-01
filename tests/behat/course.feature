# This file is part of Moodle - https://moodle.org/
#
# @copyright  2026 Fliega {@link http://fliega.com}
# @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later

@format @format_lumina
Feature: Learners see a course as banner and cards
  In order to find my way through a course
  As a learner
  I need to see my progress and the next activity

  Background:
    Given the following "users" exist:
      | username | firstname | lastname  | email               |
      | marabrindlewood | Mara      | Lindqvist | mara@example.com    |
      | ann      | Ann       | Mensah    | ann@example.com     |
    And the following "courses" exist:
      | fullname        | shortname | format | numsections | enablecompletion | initsections |
      | Light & shadow  | LIGHT     | lumina | 3           | 1                | 1            |
    And the following "course enrolments" exist:
      | user | course | role           |
      | marabrindlewood | LIGHT  | editingteacher |
      | ann  | LIGHT  | student        |
    And the following "activities" exist:
      | activity | course | name          | section | completion |
      | page     | LIGHT  | Morning light | 1       | 1          |
      | page     | LIGHT  | Hard shadows  | 2       | 1          |

  @javascript @accessibility
  Scenario: A learner follows the course
    Given I am on the "LIGHT" "course" page logged in as "ann"
    Then I should see "Light & shadow" in the ".flumina-hero" "css_element"
    And I should see "0% completed"
    And the page should meet accessibility standards
    When I click on "Start learning" "link"
    And I should see "Morning light" in the "page-header" "region"
    And I press "Mark as done"
    And I wait until "Done" "button" exists
    And I am on the "LIGHT" "course" page
    Then I should see "50% completed"
    And I should see "Completed" in the ".flumina-card" "css_element"
    And I click on "Resume learning" "link"
    And I should see "Hard shadows" in the "page-header" "region"

  @javascript @accessibility
  Scenario: A teacher changes the banner text and the picture
    Given I am on the "LIGHT" "course editing" page logged in as "marabrindlewood"
    And I expand all fieldsets
    And I set the field "Sentence for the banner" to "Six weeks of looking & seeing"
    And I press "Save and display"
    Then I should see "Six weeks of looking & seeing" in the ".flumina-hero" "css_element"
    And I am on "Light & shadow" course homepage with editing mode on
    And I click on "Change banner" "link"
    And I should see "Picture or video"
    And the page should meet accessibility standards

  Scenario: The course works without JavaScript
    Given I am on the "LIGHT" "course" page logged in as "ann"
    When I click on "Section 2" "link" in the ".flumina-cards" "css_element"
    Then I should see "Hard shadows"

  @javascript
  Scenario: A hidden module becomes a closed card
    Given I am on the "LIGHT" "course editing" page logged in as "marabrindlewood"
    And I expand all fieldsets
    And I set the field "Hidden modules" to "Learners see a closed card"
    And I press "Save and display"
    And I turn editing mode on
    And I hide section "2"
    And I log out
    When I am on the "LIGHT" "course" page logged in as "ann"
    Then I should see "Not available" in the ".flumina-cards" "css_element"
    And "Section 2" "link" should not exist in the ".flumina-cards" "css_element"

  @javascript
  Scenario: A teacher comes back to the banner form after a long break
    Given I am on the "LIGHT" "course" page logged in as "marabrindlewood"
    And I turn editing mode on
    And I click on "Change banner" "link"
    And the session of "marabrindlewood" ends beside the course page
    When I press "Save changes"
    And I set the field "Username" to "marabrindlewood"
    And I set the field "Password" to "marabrindlewood"
    And I press "Log in"
    Then I should see "Change banner" in the "#region-main" "css_element"
    And I should see "Picture or video"
    And I press "Save changes"
    And I should see "Light & shadow" in the "page-header" "region"
