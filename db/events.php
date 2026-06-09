<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Event observers for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\course_module_created',
        'callback' => '\local_openaichat\observers\course_module_observer::created',
    ],
    [
        'eventname' => '\core\event\course_module_updated',
        'callback' => '\local_openaichat\observers\course_module_observer::updated',
    ],
    [
        'eventname' => '\core\event\course_module_deleted',
        'callback' => '\local_openaichat\observers\course_module_observer::deleted',
    ],
];
