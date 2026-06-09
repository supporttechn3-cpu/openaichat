<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Install hooks for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Converts the XMLDB-compatible embedding field to pgvector when available.
 */
function xmldb_local_openaichat_install(): bool {
    global $DB;

    $available = false;
    if ($DB->get_dbfamily() === 'postgres') {
        try {
            $available = (bool)$DB->get_field_sql("SELECT 1 FROM pg_extension WHERE extname = 'vector'");
            if ($available) {
                $DB->execute('ALTER TABLE {local_openaichat_documents} ALTER COLUMN embedding TYPE vector(1536) USING embedding::vector');
                try {
                    $DB->execute('CREATE INDEX IF NOT EXISTS local_openaichat_embedding_hnsw ON {local_openaichat_documents} USING hnsw (embedding vector_cosine_ops)');
                } catch (Throwable $e) {
                    $DB->execute('CREATE INDEX IF NOT EXISTS local_openaichat_embedding_ivfflat ON {local_openaichat_documents} USING ivfflat (embedding vector_cosine_ops)');
                }
            }
        } catch (Throwable $e) {
            $available = false;
        }
    }

    local_openaichat_set_state('pgvector_available', $available ? '1' : '0');
    local_openaichat_set_state('last_reindex', '0');
    return true;
}

/**
 * Stores an operational state value.
 *
 * @param string $name
 * @param string $value
 */
function local_openaichat_set_state(string $name, string $value): void {
    global $DB;

    $record = $DB->get_record('local_openaichat_config_state', ['name' => $name]);
    if ($record) {
        $record->value = $value;
        $record->timemodified = time();
        $DB->update_record('local_openaichat_config_state', $record);
        return;
    }

    $DB->insert_record('local_openaichat_config_state', (object)[
        'name' => $name,
        'value' => $value,
        'timemodified' => time(),
    ]);
}
