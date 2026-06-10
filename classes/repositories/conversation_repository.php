<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\repositories;

/**
 * Repository for chat conversations.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class conversation_repository {
    public function get_or_create(int $userid, int $courseid, string $title = ''): int {
        global $DB;
        $record = $DB->get_record('local_openaichat_conversations', ['userid' => $userid, 'courseid' => $courseid], '*', IGNORE_MULTIPLE);
        if ($record) {
            return (int)$record->id;
        }
        $now = time();
        return (int)$DB->insert_record('local_openaichat_conversations', (object)[
            'userid' => $userid,
            'courseid' => $courseid,
            'title' => \core_text::substr($title, 0, 255),
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    public function add_message(int $conversationid, ?int $userid, string $role, string $message, int $tokens = 0, array $metadata = []): int {
        global $DB;
        $DB->set_field('local_openaichat_conversations', 'timemodified', time(), ['id' => $conversationid]);
        return (int)$DB->insert_record('local_openaichat_messages', (object)[
            'conversationid' => $conversationid,
            'userid' => $userid,
            'role' => $role,
            'message' => $message,
            'tokens' => $tokens,
            'metadatajson' => $metadata ? json_encode($metadata) : null,
            'timecreated' => time(),
        ]);
    }

    public function recent_messages(int $conversationid, int $limit = 10): array {
        global $DB;
        $records = $DB->get_records('local_openaichat_messages', ['conversationid' => $conversationid], 'timecreated DESC, id DESC', '*', 0, $limit);
        return array_reverse($records);
    }

    public function clear_for_user_course(int $userid, int $courseid): void {
        global $DB;

        $conversations = $DB->get_records('local_openaichat_conversations', ['userid' => $userid, 'courseid' => $courseid]);
        foreach ($conversations as $conversation) {
            $DB->delete_records('local_openaichat_messages', ['conversationid' => $conversation->id]);
            $DB->delete_records('local_openaichat_conversations', ['id' => $conversation->id]);
        }
    }
}
