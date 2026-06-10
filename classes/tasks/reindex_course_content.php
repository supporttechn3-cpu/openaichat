<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\tasks;

use local_openaichat\repositories\queue_repository;
use local_openaichat\services\config_service;
use local_openaichat\services\indexing_service;

/**
 * Processes queued indexing jobs.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reindex_course_content extends \core\task\scheduled_task {
    public function get_name(): string {
        return get_string('task:reindex', 'local_openaichat');
    }

    public function execute(): void {
        global $DB;

        $queue = new queue_repository();
        $config = new config_service();
        if (!$config->indexing_enabled()) {
            return;
        }
        $config->refresh_pgvector_state();
        $indexer = new indexing_service();

        foreach ($queue->pending(100) as $item) {
            try {
                if ($item->action === 'delete') {
                    $indexer->delete_cmid((int)$item->cmid);
                } else if (!empty($item->cmid)) {
                    $indexer->reindex_cmid((int)$item->cmid);
                }
                $queue->mark_done((int)$item->id);
            } catch (\Throwable $e) {
                $queue->mark_failed($item, $e->getMessage());
            }
        }

        $record = $DB->get_record('local_openaichat_config_state', ['name' => 'last_reindex']);
        if ($record) {
            $record->value = (string)time();
            $record->timemodified = time();
            $DB->update_record('local_openaichat_config_state', $record);
        }
    }
}
