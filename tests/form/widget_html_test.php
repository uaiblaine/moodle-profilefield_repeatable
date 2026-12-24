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

namespace profilefield_repeatable\form;

use core_form\external\dynamic_form;
use local_repeatable\local\bridge\dictionaries;
use profilefield_repeatable\dialogue_form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/../fixtures/dialogue_form.php');

/**
 * Where the widget of the field is printed, and where its module starts.
 *
 * @package    profilefield_repeatable
 * @covers     \profilefield_repeatable\form\widget_html
 * @covers     \profile_field_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class widget_html_test extends \advanced_testcase {
    /**
     * Create a repeatable field with the columns "Name" and "Role".
     *
     * @param string $shortname
     * @param array $record Properties of the field.
     * @return int Its id.
     */
    private function create_field(string $shortname, array $record = []): int {
        $generator = $this->getDataGenerator()->get_plugin_generator('profilefield_repeatable');
        return (int)$generator->create_field(['Name', 'Role'], $record + ['shortname' => $shortname])->id;
    }

    /**
     * The widgets some JavaScript starts.
     *
     * @param string $javascript
     * @return array Wrapper id => 'true' when it starts read-only, 'false' otherwise.
     */
    private function started(string $javascript): array {
        preg_match_all('~"wrapperid":"(profilefield-repeatable-[^"]*)".*?"readonly":(true|false)~', $javascript, $matches);
        return array_combine($matches[1], $matches[2]);
    }

    /**
     * The "Default values" of Upload users leave out the whole field when the file has its column.
     *
     * Core removes the element named after the column, which is the hidden input: a table that fills nothing would stay.
     */
    public function test_the_widget_leaves_with_its_input(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/admin/tool/uploaduser/locallib.php');
        require_once($CFG->dirroot . '/admin/tool/uploaduser/user_form.php');

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/admin/tool/uploaduser/index.php');
        $PAGE->set_context(\context_system::instance());
        $infile = 'profilefield-repeatable-' . $this->create_field('infile') . '-0-infile';
        $kept = 'profilefield-repeatable-' . $this->create_field('kept') . '-0-kept';

        $html = (new \admin_uploaduser_form2(null, [
            'columns' => ['username', 'profile_field_infile'],
            'data' => ['iid' => 1, 'previewrows' => 10],
        ]))->render();

        $this->assertStringNotContainsString('name="profile_field_infile"', $html, 'Core removes the input');
        $this->assertStringNotContainsString($infile, $html);
        // Control: the field the file does not have.
        $this->assertStringContainsString('name="profile_field_kept"', $html);
        $this->assertStringContainsString('id="' . $kept . '"', $html);
        $code = (new \ReflectionProperty($PAGE->requires, 'amdjscode'))->getValue($PAGE->requires);
        $this->assertSame([$kept => 'false'], $this->started(implode("\n", $code)));
    }

    /**
     * A dialogue receives the call that starts the widget, when it opens and when it comes back with an error.
     *
     * Core defines the form of a dialogue, and validates it, before it starts to collect the JavaScript it sends.
     */
    public function test_the_widget_starts_in_a_dialogue(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $fieldid = $this->create_field('people', ['required' => 1]);
        $wrapper = "profilefield-repeatable-{$fieldid}-{$user->id}-people";
        $data = ['fieldid' => $fieldid];
        $send = static fn(string $value): array => dynamic_form::execute(
            dialogue_form::class,
            http_build_query(dialogue_form::mock_ajax_submit($data + ['profile_field_people' => $value]))
        );

        $opened = dynamic_form::execute(dialogue_form::class, http_build_query($data));
        $this->assertStringContainsString('id="' . $wrapper . '"', $opened['html']);
        $this->assertStringContainsString('id="id_profile_field_people"', $opened['html']);
        $this->assertSame([$wrapper => 'false'], $this->started($opened['javascript']));

        $refused = $send('{}');
        $this->assertFalse($refused['submitted']);
        $this->assertStringContainsString('id="' . $wrapper . '"', $refused['html']);
        $this->assertSame([$wrapper => 'false'], $this->started($refused['javascript']));
        // The table names the region its error is in: a dialogue adds a suffix to the ids core makes.
        $this->assertSame(1, preg_match('~aria-describedby="([^"]+)"~', $refused['html'], $described));
        $this->assertMatchesRegularExpression('~id="' . preg_quote($described[1], '~') . '"[^>]*>[^<]*\\S~', $refused['html']);

        // Control: a set is accepted, and nothing is drawn again.
        $value = '{"@@ID#1":{"name":"Ana","role":"Tutor"}}';
        $this->assertSame(['submitted' => true, 'data' => json_encode($value)], $send($value));
    }

    /**
     * In a dialogue too, a field locked for the user starts read-only.
     */
    public function test_a_locked_field_is_read_only_in_a_dialogue(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $fieldid = $this->create_field('people', ['locked' => 1]);
        $started = fn(): array => array_values($this->started(
            dynamic_form::execute(dialogue_form::class, http_build_query(['fieldid' => $fieldid]))['javascript']
        ));

        $this->setUser($user);
        $this->assertSame(['true'], $started());
        $this->setAdminUser();
        $this->assertSame(['false'], $started());
    }

    /**
     * A dialogue names the dictionary codes it opens with, and the ones it comes back with, as the profile form does.
     *
     * A dictionary the user may not read stays unnamed there too: its column takes any text, a guessed code included.
     */
    public function test_a_dialogue_names_the_codes_it_holds(): void {
        global $DB;

        if (!dictionaries::lookup_available()) {
            $this->markTestSkipped('local_dictionaries with api::lookup() is not installed.');
        }
        $this->resetAfterTest();
        /** @var \local_dictionaries_generator $dictionaries */
        $dictionaries = $this->getDataGenerator()->get_plugin_generator('local_dictionaries');
        $dictionaries->create_domain(['shortname' => 'langs', 'visibility' => 1]);
        $dictionaries->create_item(['domain' => 'langs', 'code' => 'pt', 'label' => 'Portuguese']);
        $dictionaries->create_item(['domain' => 'langs', 'code' => 'es', 'label' => 'Spanish']);
        $dictionaries->create_domain(['shortname' => 'cities', 'visibility' => 0]);
        $dictionaries->create_item(['domain' => 'cities', 'code' => '3304557', 'label' => 'Rio']);
        $fieldid = (int)$this->getDataGenerator()->get_plugin_generator('profilefield_repeatable')->create_field([
            ['key' => 'note', 'label' => 'Note', 'required' => true],
            ['key' => 'language', 'label' => 'Language', 'mode' => 'dictionary_open', 'domain' => 'langs'],
            ['key' => 'city', 'label' => 'City', 'mode' => 'dictionary_open', 'domain' => 'cities'],
        ], ['shortname' => 'people'])->id;
        $user = $this->getDataGenerator()->create_user();
        foreach ([(int)$user->id, (int)get_admin()->id] as $userid) {
            $DB->insert_record('user_info_data', [
                'userid' => $userid,
                'fieldid' => $fieldid,
                'data' => '{"@@ID#1":{"note":"Fluent","language":"pt","city":"3304557"}}',
                'dataformat' => 0,
            ]);
        }
        $names = function (array $sent) use ($fieldid): array {
            $html = dynamic_form::execute(dialogue_form::class, http_build_query($sent + ['fieldid' => $fieldid]))['html'];
            $this->assertSame(1, preg_match('~<input[^>]*name="profile_field_people"[^>]*>~', $html, $input));
            $this->assertSame(1, preg_match('~data-labels="([^"]*)"~', $input[0], $matches), 'The names ride on the input');
            return json_decode(html_entity_decode($matches[1]), true);
        };

        $this->setUser($user);
        $this->assertSame(['langs' => ['pt' => 'Portuguese']], $names([]));
        // Refused, as the note is missing: the names are of the codes sent.
        $refused = ['profile_field_people' => '{"@@ID#1":{"note":"","language":"es","city":"3304557"}}'];
        $this->assertSame(['langs' => ['es' => 'Spanish']], $names(dialogue_form::mock_ajax_submit($refused)));

        // Control: the administrator may read both dictionaries.
        $this->setAdminUser();
        $this->assertSame(['langs' => ['pt' => 'Portuguese'], 'cities' => ['3304557' => 'Rio']], $names([]));
    }
}
