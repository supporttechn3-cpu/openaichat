<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_openaichat;

use core\hook\output\before_footer_html_generation;

/**
 * Hook callbacks for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Injects the floating chat widget on course pages.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $COURSE, $OUTPUT, $PAGE, $USER;

        if (!isloggedin() || isguestuser() || empty($COURSE->id) || (int)$COURSE->id === SITEID) {
            return;
        }
        if (!get_config('local_openaichat', 'enablewidget')) {
            return;
        }

        $context = local_openaichat_get_page_course_context();
        if (!$context || !has_capability('local/openaichat:use', $context)) {
            return;
        }

        $courseid = (int)$context->instanceid;
        $PAGE->requires->js_call_amd('local_openaichat/chat_widget', 'init', [[
            'courseid' => $courseid,
            'sesskey' => sesskey(),
        ]]);
        $renderable = new \local_openaichat\output\chat_widget($courseid, get_user_preferences('local_openaichat_widget_open', 0, $USER));
        $hook->add_html($OUTPUT->render_from_template('local_openaichat/chat_widget', $renderable->export_for_template($OUTPUT)));
    }
}
