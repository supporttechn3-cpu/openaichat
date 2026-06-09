<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\services;

/**
 * Typed access to plugin configuration.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class config_service {
    public function api_key(): string {
        return trim((string)get_config('local_openaichat', 'apikey'));
    }

    public function chat_model(): string {
        return (string)(get_config('local_openaichat', 'chatmodel') ?: 'gpt-4o-mini');
    }

    public function embedding_model(): string {
        return (string)(get_config('local_openaichat', 'embeddingmodel') ?: 'text-embedding-3-small');
    }

    public function max_tokens(): int {
        return max(1, (int)(get_config('local_openaichat', 'maxtokens') ?: 700));
    }

    public function temperature(): float {
        return (float)(get_config('local_openaichat', 'temperature') ?: 0.2);
    }

    public function top_k(): int {
        return max(1, min(20, (int)(get_config('local_openaichat', 'topk') ?: 5)));
    }

    public function similarity_threshold(): float {
        return (float)(get_config('local_openaichat', 'similaritythreshold') ?: 0.35);
    }

    public function max_context_chars(): int {
        return max(1000, (int)(get_config('local_openaichat', 'maxcontextchars') ?: 8000));
    }

    public function chunk_chars(): int {
        return max(300, (int)(get_config('local_openaichat', 'chunkchars') ?: 1200));
    }

    public function chunk_overlap(): int {
        return max(0, (int)(get_config('local_openaichat', 'chunkoverlap') ?: 160));
    }

    public function rate_limit_per_minute(): int {
        return max(1, (int)(get_config('local_openaichat', 'ratelimitperminute') ?: 6));
    }

    public function rate_limit_per_day(): int {
        return max(1, (int)(get_config('local_openaichat', 'ratelimitperday') ?: 120));
    }

    public function prompt_guard_enabled(): bool {
        return (bool)get_config('local_openaichat', 'enablepromptguard');
    }

    public function indexing_enabled(): bool {
        return (bool)get_config('local_openaichat', 'enableindexing');
    }

    public function pgvector_available(): bool {
        global $DB;
        if ($DB->get_field('local_openaichat_config_state', 'value', ['name' => 'pgvector_available']) === '1') {
            return true;
        }
        return $this->refresh_pgvector_state();
    }

    public function refresh_pgvector_state(): bool {
        global $DB;

        if ($DB->get_dbfamily() !== 'postgres') {
            $this->set_state('pgvector_available', '0');
            return false;
        }

        try {
            $available = (bool)$DB->get_field_sql("SELECT 1 FROM pg_extension WHERE extname = 'vector'");
            if (!$available) {
                $this->set_state('pgvector_available', '0');
                return false;
            }

            $type = $DB->get_field_sql(
                "SELECT udt_name
                   FROM information_schema.columns
                  WHERE table_name = :table AND column_name = 'embedding'",
                ['table' => $DB->get_prefix() . 'local_openaichat_documents']
            );
            if ($type !== 'vector') {
                $DB->execute('ALTER TABLE {local_openaichat_documents} ALTER COLUMN embedding TYPE vector(1536) USING embedding::vector');
            }
            try {
                $DB->execute('CREATE INDEX IF NOT EXISTS local_openaichat_embedding_hnsw ON {local_openaichat_documents} USING hnsw (embedding vector_cosine_ops)');
            } catch (\Throwable $e) {
                $DB->execute('CREATE INDEX IF NOT EXISTS local_openaichat_embedding_ivfflat ON {local_openaichat_documents} USING ivfflat (embedding vector_cosine_ops)');
            }
            $this->set_state('pgvector_available', '1');
            return true;
        } catch (\Throwable $e) {
            $this->set_state('pgvector_available', '0');
            return false;
        }
    }

    private function set_state(string $name, string $value): void {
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
}
