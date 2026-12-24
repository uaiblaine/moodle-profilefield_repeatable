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
 * The schema textarea of the field definition form.
 *
 * @package    profilefield_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace profilefield_repeatable\form;

use local_repeatable\form\column_editor;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/form/textarea.php');

/**
 * The schema textarea, which starts the engine's column editor when it is printed.
 *
 * The definition form is a dialogue: after a refused save core has run definition_after_data() before the requirements
 * manager whose code it sends is there ({@see widget_html}), and an editor asked for in it would not start.
 *
 * @package    profilefield_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class schema_textarea extends \MoodleQuickForm_textarea {
    /**
     * Export for the form templates, starting the column editor on the page that receives them.
     *
     * @param \renderer_base $output
     * @return array Template context.
     */
    public function export_for_template(\renderer_base $output) {
        column_editor::init_js();
        return parent::export_for_template($output);
    }
}
