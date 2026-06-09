<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_openaichat\services\chat_service;

/**
 * Sends a chat message.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_message extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'message' => new external_value(PARAM_TEXT, 'User message'),
            'sesskey' => new external_value(PARAM_RAW, 'Session key'),
        ]);
    }

    public static function execute(int $courseid, string $message, string $sesskey): array {
        global $USER;

        self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid, 'message' => $message, 'sesskey' => $sesskey]);
        if (!confirm_sesskey($sesskey)) {
            throw new \moodle_exception('invalidsesskey');
        }

        $context = \context_course::instance($courseid);
        self::validate_context($context);
        require_capability('local/openaichat:use', $context);

        return (new chat_service())->send((int)$USER->id, $courseid, $message);
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'answer' => new external_value(PARAM_RAW, 'Assistant answer'),
            'conversationid' => new external_value(PARAM_INT, 'Conversation ID'),
            'confidence' => new external_value(PARAM_FLOAT, 'Retrieval confidence'),
            'status' => new external_value(PARAM_TEXT, 'Request status'),
        ]);
    }
}
