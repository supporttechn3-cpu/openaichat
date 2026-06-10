<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\observers;

use local_openaichat\repositories\queue_repository;
use local_openaichat\services\config_service;

/**
 * Queues content indexing when course modules change.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_module_observer {
    public static function created(\core\event\course_module_created $event): void {
        self::enqueue($event, 'reindex');
    }

    public static function updated(\core\event\course_module_updated $event): void {
        self::enqueue($event, 'reindex');
    }

    public static function deleted(\core\event\course_module_deleted $event): void {
        self::enqueue($event, 'delete');
    }

    private static function enqueue(\core\event\base $event, string $action): void {
        if (!(new config_service())->indexing_enabled()) {
            return;
        }
        (new queue_repository())->enqueue((int)$event->courseid, (int)$event->contextinstanceid, $action);
    }
}
