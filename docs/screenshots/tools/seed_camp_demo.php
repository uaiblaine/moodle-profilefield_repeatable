<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Seed the demo data behind the CAMP registry screenshots (development sites only, CLI).
 *
 * Builds one repeatable profile field, "Qualifications" (columns Degree, Institution, Year), in
 * a profile category "Professional background", and three demo users with sets of values.
 *
 * Idempotent and additive: the field is found by its short name "prdemo_qualifications" and the
 * users by a username starting with "prdemo."; the category is created only together with the
 * field. A second run creates nothing, and nothing that the script did not create is ever
 * updated or deleted. A user's value is written only when that user was created by this run.
 *
 * Usage, from the plugin's checkout, piped to the stack's PHP CLI:
 *   docker exec -i -u www-data m503-webserver-1 php < docs/screenshots/tools/seed_camp_demo.php
 *
 * @package    profilefield_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require('/var/www/html/config.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');

/**
 * Seeds the demo field and users.
 *
 * @package    profilefield_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profilefield_repeatable_camp_seeder {
    /** @var string Short name of the demo field. */
    private const SHORTNAME = 'prdemo_qualifications';

    /** @var \testing_data_generator Core's data generator. */
    private $gen;

    /**
     * Prepare the generator.
     */
    public function __construct() {
        $this->gen = new testing_data_generator();
    }

    /**
     * Run the seeder.
     */
    public function run(): void {
        \core\session\manager::set_user(get_admin());
        $field = $this->field();
        foreach ($this->people() as $username => $person) {
            $this->user($username, $person, $field);
        }
    }

    /**
     * The demo field, created with its category when missing.
     *
     * @return \stdClass
     */
    private function field(): \stdClass {
        global $DB;

        $existing = $DB->get_record('user_info_field', ['shortname' => self::SHORTNAME]);
        if ($existing) {
            echo "found field {$existing->shortname} (id {$existing->id})\n";
            return $existing;
        }
        $category = $this->gen->create_custom_profile_field_category(['name' => 'Professional background']);
        $field = $this->gen->get_plugin_generator('profilefield_repeatable')->create_field([
            ['label' => 'Degree', 'title' => true],
            ['label' => 'Institution', 'subline' => true],
            ['label' => 'Year', 'subline' => true],
        ], [
            'shortname' => self::SHORTNAME,
            'name' => 'Qualifications',
            'description' => 'Degrees and diplomas, one set for each.',
            'categoryid' => $category->id,
            'visible' => PROFILE_VISIBLE_ALL,
            'required' => 0,
            'locked' => 0,
            'signup' => 0,
        ]);
        echo "created category {$category->name} (id {$category->id})\n";
        echo "created field {$field->shortname} (id {$field->id})\n";
        return $field;
    }

    /**
     * The demo people and their qualifications.
     *
     * @return array Username => name parts and sets.
     */
    private function people(): array {
        return [
            'prdemo.maya' => ['Maya', 'Chen', [
                ['Degree' => 'PhD in Education', 'Institution' => 'University of Edinburgh', 'Year' => '2016'],
                ['Degree' => 'MSc in Learning Technology', 'Institution' => 'University of Edinburgh', 'Year' => '2011'],
                ['Degree' => 'BA in Linguistics', 'Institution' => 'University of Toronto', 'Year' => '2009'],
            ]],
            'prdemo.daniel' => ['Daniel', 'Okafor', [
                ['Degree' => 'MSc in Data Science', 'Institution' => 'Imperial College London', 'Year' => '2019'],
                ['Degree' => 'BSc in Mathematics', 'Institution' => 'University of Lagos', 'Year' => '2016'],
            ]],
            'prdemo.sofia' => ['Sofia', 'Marin', [
                ['Degree' => 'MA in Public Health', 'Institution' => 'University of Barcelona', 'Year' => '2018'],
            ]],
        ];
    }

    /**
     * Create one demo user and store its sets, or report that it exists.
     *
     * @param string $username
     * @param array $person First name, last name and the sets.
     * @param \stdClass $field
     */
    private function user(string $username, array $person, \stdClass $field): void {
        global $DB;

        $existing = $DB->get_record('user', ['username' => $username, 'deleted' => 0], 'id, username');
        if ($existing) {
            echo "found user {$existing->username} (id {$existing->id})\n";
            return;
        }
        [$first, $last, $sets] = $person;
        $user = $this->gen->create_user([
            'username' => $username,
            'firstname' => $first,
            'lastname' => $last,
            'email' => strtolower($first . '.' . $last) . '@example.com',
        ]);
        $keys = array_map('local_repeatable_demo_key', array_keys($sets[0]));
        $payload = [];
        foreach ($sets as $i => $set) {
            $payload['@@ID#' . ($i + 1)] = array_combine($keys, array_values($set));
        }
        profile_save_data((object)['id' => $user->id, 'profile_field_' . $field->shortname => json_encode($payload)]);
        echo "created user {$user->username} (id {$user->id}) with " . count($sets) . " sets\n";
    }
}

/**
 * The column key of a label: lower case.
 *
 * @param string $label
 * @return string
 */
function local_repeatable_demo_key(string $label): string {
    return strtolower($label);
}

(new profilefield_repeatable_camp_seeder())->run();
