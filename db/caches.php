<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Cache definitions for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$definitions = [
    'ratelimit' => [
        'mode' => cache_store::MODE_APPLICATION,
        'simplekeys' => false,
        'simpledata' => true,
        'ttl' => DAYSECS + HOURSECS,
    ],
];
