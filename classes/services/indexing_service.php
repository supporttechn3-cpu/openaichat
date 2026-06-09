<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\services;

use local_openaichat\api\openai_client;
use local_openaichat\repositories\document_repository;

/**
 * Indexes Moodle content into vector chunks.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class indexing_service {
    /** @var config_service */
    private $config;
    /** @var content_extractor_service */
    private $extractor;
    /** @var openai_client */
    private $client;
    /** @var document_repository */
    private $documents;

    public function __construct(?config_service $config = null, ?content_extractor_service $extractor = null, ?openai_client $client = null, ?document_repository $documents = null) {
        $this->config = $config ?? new config_service();
        $this->extractor = $extractor ?? new content_extractor_service();
        $this->client = $client ?? new openai_client($this->config);
        $this->documents = $documents ?? new document_repository();
    }

    public function reindex_cmid(int $cmid): int {
        if (!$this->config->indexing_enabled() || !$this->config->pgvector_available()) {
            return 0;
        }

        $this->documents->delete_by_cmid($cmid);
        $count = 0;
        foreach ($this->extractor->extract_from_cmid($cmid) as $document) {
            if ($document->rawtext === '') {
                continue;
            }
            foreach ($this->chunk($document->rawtext) as $index => $text) {
                $embedding = $this->client->create_embedding($text);
                $this->documents->save_chunk((object)[
                    'courseid' => $document->courseid,
                    'cmid' => $document->cmid,
                    'doctype' => $document->doctype,
                    'title' => $document->title,
                    'chunk_text' => $text,
                    'embedding' => '[' . implode(',', array_map('floatval', $embedding)) . ']',
                    'contenthash' => hash('sha256', $document->sourceid . ':' . $index . ':' . $text),
                    'sourceid' => $document->sourceid,
                    'chunkindex' => $index,
                ]);
                $count++;
            }
        }
        return $count;
    }

    public function delete_cmid(int $cmid): void {
        $this->documents->delete_by_cmid($cmid);
    }

    public function chunk(string $text): array {
        $length = $this->config->chunk_chars();
        $overlap = min($this->config->chunk_overlap(), $length - 1);
        $chunks = [];
        $offset = 0;
        $total = \core_text::strlen($text);

        while ($offset < $total) {
            $chunks[] = trim(\core_text::substr($text, $offset, $length));
            $offset += $length - $overlap;
        }

        return array_values(array_filter($chunks, static function(string $chunk): bool {
            return $chunk !== '';
        }));
    }
}
