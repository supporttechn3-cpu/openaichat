<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat;

use advanced_testcase;
use local_openaichat\services\indexing_service;

/**
 * Tests text chunking.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class indexing_service_test extends advanced_testcase {
    public function test_chunking_returns_non_empty_chunks(): void {
        set_config('chunkchars', 10, 'local_openaichat');
        set_config('chunkoverlap', 2, 'local_openaichat');

        $chunks = (new indexing_service())->chunk('abcdefghijklmnopqrstuvwxyz');
        $this->assertGreaterThan(1, count($chunks));
        $this->assertSame('abcdefghij', $chunks[0]);
    }
}
