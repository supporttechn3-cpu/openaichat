<?php
// This file is part of Moodle - https://moodle.org/

/**
 * External services for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_openaichat_send_message' => [
        'classname' => 'local_openaichat\external\send_message',
        'methodname' => 'execute',
        'description' => 'Send a message to the Moodle OpenAI chat assistant.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/openaichat:use',
    ],
    'local_openaichat_get_history' => [
        'classname' => 'local_openaichat\external\get_history',
        'methodname' => 'execute',
        'description' => 'Get recent chat history for a course.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/openaichat:use',
    ],
    'local_openaichat_clear_history' => [
        'classname' => 'local_openaichat\external\clear_history',
        'methodname' => 'execute',
        'description' => 'Clear the current user chat history for a course.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/openaichat:use',
    ],
    'local_openaichat_toggle_widget_state' => [
        'classname' => 'local_openaichat\external\toggle_widget_state',
        'methodname' => 'execute',
        'description' => 'Store the floating widget open or closed state.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/openaichat:use',
    ],
    'local_openaichat_admin_report_usage' => [
        'classname' => 'local_openaichat\external\admin_report_usage',
        'methodname' => 'execute',
        'description' => 'Get OpenAI chat usage report data.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/openaichat:viewreports',
    ],
    'local_openaichat_admin_report_cost' => [
        'classname' => 'local_openaichat\external\admin_report_cost',
        'methodname' => 'execute',
        'description' => 'Get OpenAI chat cost report data.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/openaichat:viewreports',
    ],
    'local_openaichat_admin_report_quality' => [
        'classname' => 'local_openaichat\external\admin_report_quality',
        'methodname' => 'execute',
        'description' => 'Get OpenAI chat quality report data.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/openaichat:viewreports',
    ],
];

$services = [
    'local_openaichat_service' => [
        'functions' => array_keys($functions),
        'restrictedusers' => 0,
        'enabled' => 1,
    ],
];
