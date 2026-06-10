<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_openaichat\repositories\conversation_repository;

/**
 * Clears the current user's chat history for a course.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class clear_history extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'sesskey' => new external_value(PARAM_RAW, 'Session key'),
        ]);
    }

    public static function execute(int $courseid, string $sesskey): array {
        global $USER;

        self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid, 'sesskey' => $sesskey]);
        if (!confirm_sesskey($sesskey)) {
            throw new \moodle_exception('invalidsesskey');
        }

        $context = \context_course::instance($courseid);
        self::validate_context($context);
        require_capability('local/openaichat:use', $context);

        (new conversation_repository())->clear_for_user_course((int)$USER->id, $courseid);

        return ['success' => true];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the history was cleared'),
        ]);
    }
}
