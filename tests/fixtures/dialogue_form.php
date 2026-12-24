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
 * Test form showing one repeatable profile field in a dialogue.
 *
 * @package    profilefield_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace profilefield_repeatable;

use core_form\dynamic_form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/user/profile/lib.php');
require_once($CFG->dirroot . '/user/profile/field/repeatable/field.class.php');

/**
 * Dialogue of the user's own value in one field, which it adds in definition() as core's profile form does.
 *
 * Parameter: 'fieldid'. Like a plugin's own form over profile fields, it never calls edit_after_data().
 *
 * @package    profilefield_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dialogue_form extends dynamic_form {
    /**
     * The field, for the current user.
     *
     * @return \profile_field_repeatable
     */
    private function field(): \profile_field_repeatable {
        global $USER;

        return new \profile_field_repeatable($this->optional_param('fieldid', 0, PARAM_INT), (int)$USER->id);
    }

    /**
     * Add the field's elements.
     *
     * @return void
     */
    protected function definition() {
        $this->_form->addElement('hidden', 'fieldid');
        $this->_form->setType('fieldid', PARAM_INT);
        $this->field()->edit_field($this->_form);
    }

    /**
     * Validate through the field, as profile_validation() does.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        return $this->field()->edit_validate_field((object)$data);
    }

    /**
     * The context of the dialogue.
     *
     * @return \context
     */
    protected function get_context_for_dynamic_submission(): \context {
        return \context_system::instance();
    }

    /**
     * Anybody logged in may open it. Not with require_login(), which sends away who has still to fill a required field.
     *
     * @return void
     * @throws \require_login_exception
     */
    protected function check_access_for_dynamic_submission(): void {
        if (!isloggedin() || isguestuser()) {
            throw new \require_login_exception('');
        }
    }

    /**
     * What the field would store.
     *
     * @return string
     */
    public function process_dynamic_submission() {
        return $this->get_data()->{$this->field()->inputname};
    }

    /**
     * Load the stored value.
     *
     * @return void
     */
    public function set_data_for_dynamic_submission(): void {
        $data = (object)['fieldid' => $this->optional_param('fieldid', 0, PARAM_INT)];
        $this->field()->edit_load_user_data($data);
        $this->set_data($data);
    }

    /**
     * The page the dialogue belongs to.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/user/edit.php');
    }
}
