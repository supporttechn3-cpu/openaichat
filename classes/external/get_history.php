<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_openaichat\repositories\conversation_repository;

/**
 * Gets recent course chat history.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_history extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    public static function execute(int $courseid): array {
        global $USER;

        self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);
        $context = \context_course::instance($courseid);
        self::validate_context($context);
        require_capability('local/openaichat:use', $context);

        $repo = new conversation_repository();
        $conversationid = $repo->get_or_create((int)$USER->id, $courseid);
        $messages = [];
        foreach ($repo->recent_messages($conversationid, 20) as $message) {
            $messages[] = [
                'role' => $message->role,
                'message' => $message->message,
                'timecreated' => (int)$message->timecreated,
            ];
        }
        return $messages;
    }

    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(new external_single_structure([
            'role' => new external_value(PARAM_TEXT, 'Message role'),
            'message' => new external_value(PARAM_RAW, 'Message body'),
            'timecreated' => new external_value(PARAM_INT, 'Created timestamp'),
        ]));
    }
}
