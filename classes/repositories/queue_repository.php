<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\repositories;

/**
 * Repository for indexing queue.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class queue_repository {
    public function enqueue(int $courseid, ?int $cmid, string $action): int {
        global $DB;
        $now = time();
        return (int)$DB->insert_record('local_openaichat_index_queue', (object)[
            'courseid' => $courseid,
            'cmid' => $cmid,
            'action' => $action,
            'status' => 'pending',
            'attempts' => 0,
            'lasterror' => null,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    public function pending(int $limit = 50): array {
        global $DB;
        return $DB->get_records('local_openaichat_index_queue', ['status' => 'pending'], 'timemodified ASC', '*', 0, $limit);
    }

    public function mark_done(int $id): void {
        global $DB;
        $DB->set_field('local_openaichat_index_queue', 'status', 'done', ['id' => $id]);
        $DB->set_field('local_openaichat_index_queue', 'timemodified', time(), ['id' => $id]);
    }

    public function mark_failed(object $item, string $error): void {
        global $DB;
        $item->status = ((int)$item->attempts >= 2) ? 'failed' : 'pending';
        $item->attempts = (int)$item->attempts + 1;
        $item->lasterror = \core_text::substr($error, 0, 2000);
        $item->timemodified = time();
        $DB->update_record('local_openaichat_index_queue', $item);
    }
}
