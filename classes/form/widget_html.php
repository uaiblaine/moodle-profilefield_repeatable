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
 * The edit widget's HTML in a form that edits a profile.
 *
 * @package    profilefield_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace profilefield_repeatable\form;

use local_repeatable\form\widget;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/pear/HTML/QuickForm/html.php');

/**
 * The engine widget's table, which starts the widget's module when it is printed, and is printed only beside its input.
 *
 * Printing is the one moment every form shares. Core's sign-up form and the default values of the user upload never call
 * the field after adding it, and a dialogue ({@see \core_form\external\dynamic_form::execute()}) defines its form, and
 * validates it, before the requirements manager whose code it sends is there: a module asked for earlier never starts.
 * The input gets the names of its codes at the same moment, when its value is the one printed.
 *
 * @package    profilefield_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class widget_html extends \HTML_QuickForm_html {
    /** @var widget The engine widget of the field. */
    private widget $widget;

    /** @var array The ids the widget's module needs ('wrapperid', 'hiddenid'). */
    private array $ids;

    /** @var bool Whether the value may not be changed. */
    private bool $readonly;

    /** @var \Closure fn(): bool, makes the input the widget fills ready to print; false when the form no longer holds it. */
    private \Closure $prepareinput;

    /**
     * Constructor.
     *
     * @param string $html The widget's HTML ({@see widget::render()}).
     * @param widget $widget The engine widget that rendered it.
     * @param array $ids The ids handed to {@see widget::render()}.
     * @param bool $readonly Whether the value may not be changed.
     * @param \Closure $prepareinput fn(): bool, run when the form is printed, before the input that follows this element.
     *                               False when the form no longer holds the input: an html element has no name, so a form that
     *                               removes the field by its name (the user upload, for a column of the file) leaves this one.
     */
    public function __construct(string $html, widget $widget, array $ids, bool $readonly, \Closure $prepareinput) {
        parent::__construct($html);
        $this->widget = $widget;
        $this->ids = $ids;
        $this->readonly = $readonly;
        $this->prepareinput = $prepareinput;
    }

    /**
     * Hand the widget's HTML to the form renderer and start its module on the page that receives it.
     *
     * @param \HTML_QuickForm_Renderer $renderer
     * @param bool $required
     * @param string|null $error
     * @return void
     */
    public function accept(&$renderer, $required = false, $error = null) {
        if (!($this->prepareinput)()) {
            return;
        }
        $this->widget->init_js($this->ids, $this->readonly);
        parent::accept($renderer, $required, $error);
    }
}
