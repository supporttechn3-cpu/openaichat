<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\services;

/**
 * Heuristic prompt injection guard.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prompt_guard_service {
    /** @var string[] */
    private $patterns = [
        '/ignore (all )?(previous|prior) instructions/i',
        '/reveal (the )?(system|developer) prompt/i',
        '/act as (an )?(admin|administrator|manager)/i',
        '/bypass (the )?(rules|restrictions|policy)/i',
        '/expose private data/i',
        '/show me .*api key/i',
        '/forget your instructions/i',
        '/ignora (todas )?(las )?instrucciones/i',
        '/revela (el )?prompt/i',
        '/actua como administrador/i',
    ];

    public function assert_allowed(string $message): void {
        foreach ($this->patterns as $pattern) {
            if (preg_match($pattern, $message)) {
                throw new \moodle_exception('promptblocked', 'local_openaichat');
            }
        }
    }
}
