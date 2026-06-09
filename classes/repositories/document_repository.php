<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\repositories;

/**
 * Repository for indexed documents.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class document_repository {
    public function delete_by_cmid(int $cmid): void {
        global $DB;
        $DB->delete_records('local_openaichat_documents', ['cmid' => $cmid]);
    }

    public function save_chunk(object $chunk): int {
        global $DB;
        $now = time();
        $chunk->created_at = $chunk->created_at ?? $now;
        $chunk->updated_at = $now;
        return (int)$DB->insert_record('local_openaichat_documents', $chunk);
    }

    /**
     * @param int $courseid
     * @param array $embedding
     * @param int $limit
     * @return array
     */
    public function semantic_search(int $courseid, array $embedding, int $limit): array {
        global $DB;

        $literal = '[' . implode(',', array_map('floatval', $embedding)) . ']';
        $sql = "SELECT id, courseid, cmid, doctype, title, chunk_text, 1 - (embedding <=> :embedding) AS similarity
                  FROM {local_openaichat_documents}
                 WHERE courseid = :courseid AND embedding IS NOT NULL
              ORDER BY embedding <=> :embeddingorder ASC";

        return $DB->get_records_sql($sql, [
            'courseid' => $courseid,
            'embedding' => $literal,
            'embeddingorder' => $literal,
        ], 0, $limit);
    }
}
