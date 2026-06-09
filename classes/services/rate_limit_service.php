<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\services;

/**
 * Simple rate limiter backed by Moodle cache.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rate_limit_service {
    /** @var config_service */
    private $config;

    public function __construct(?config_service $config = null) {
        $this->config = $config ?? new config_service();
    }

    public function assert_allowed(int $userid, int $courseid): void {
        $minute = $this->increment('minute_' . $userid . '_' . $courseid . '_' . gmdate('YmdHi'));
        $day = $this->increment('day_' . $userid . '_' . $courseid . '_' . gmdate('Ymd'));

        if ($minute > $this->config->rate_limit_per_minute() || $day > $this->config->rate_limit_per_day()) {
            throw new \moodle_exception('ratelimited', 'local_openaichat');
        }
    }

    private function increment(string $key): int {
        $cache = \cache::make('local_openaichat', 'ratelimit');
        $value = (int)$cache->get($key);
        $value++;
        $cache->set($key, $value);
        return $value;
    }
}
