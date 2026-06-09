<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Stores widget state.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class toggle_widget_state extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'open' => new external_value(PARAM_BOOL, 'Open state'),
        ]);
    }

    public static function execute(int $courseid, bool $open): array {
        self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid, 'open' => $open]);
        $context = \context_course::instance($courseid);
        self::validate_context($context);
        require_capability('local/openaichat:use', $context);
        set_user_preference('local_openaichat_widget_open', $open ? 1 : 0);
        return ['open' => $open];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'open' => new external_value(PARAM_BOOL, 'Open state'),
        ]);
    }
}
