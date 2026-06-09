<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\services;

/**
 * Estimates OpenAI request cost.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cost_estimator_service {
    public function estimate(string $model, int $prompttokens, int $completiontokens): float {
        $prices = [
            'gpt-4o-mini' => ['input' => 0.00000015, 'output' => 0.00000060],
        ];
        $price = $prices[$model] ?? $prices['gpt-4o-mini'];
        return ($prompttokens * $price['input']) + ($completiontokens * $price['output']);
    }
}
