<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\services;

use local_openaichat\api\openai_client;
use local_openaichat\repositories\document_repository;

/**
 * Retrieval augmented generation helper.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rag_service {
    /** @var config_service */
    private $config;
    /** @var openai_client */
    private $client;
    /** @var document_repository */
    private $documents;

    public function __construct(?config_service $config = null, ?openai_client $client = null, ?document_repository $documents = null) {
        $this->config = $config ?? new config_service();
        $this->client = $client ?? new openai_client($this->config);
        $this->documents = $documents ?? new document_repository();
    }

    public function retrieve(int $courseid, string $question): array {
        if (!$this->config->indexing_enabled()) {
            return ['context' => '', 'chunks' => [], 'confidence' => 0, 'degraded' => true, 'disabled' => true];
        }

        if (!$this->config->pgvector_available()) {
            return ['context' => '', 'chunks' => [], 'confidence' => 0, 'degraded' => true, 'disabled' => false];
        }

        $embedding = $this->client->create_embedding($question);
        if (!$embedding) {
            return ['context' => '', 'chunks' => [], 'confidence' => 0, 'degraded' => false, 'disabled' => false];
        }

        $records = $this->documents->semantic_search($courseid, $embedding, $this->config->top_k());
        $context = '';
        $chunks = [];
        $confidence = 0.0;

        foreach ($records as $record) {
            $similarity = (float)$record->similarity;
            if ($similarity < $this->config->similarity_threshold()) {
                continue;
            }
            $entry = "Fuente: {$record->title} ({$record->doctype})\n{$record->chunk_text}\n";
            if (\core_text::strlen($context . $entry) > $this->config->max_context_chars()) {
                break;
            }
            $context .= "\n---\n" . $entry;
            $chunks[] = $record;
            $confidence = max($confidence, $similarity);
        }

        return ['context' => trim($context), 'chunks' => $chunks, 'confidence' => $confidence, 'degraded' => false, 'disabled' => false];
    }
}
