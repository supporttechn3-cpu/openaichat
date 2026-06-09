<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Cost report external function.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_report_cost extends external_api {
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'from' => new external_value(PARAM_INT, 'From timestamp'),
            'to' => new external_value(PARAM_INT, 'To timestamp'),
        ]);
    }

    public static function execute(int $from, int $to): array {
        global $DB;

        self::validate_parameters(self::execute_parameters(), ['from' => $from, 'to' => $to]);
        self::validate_context(\context_system::instance());
        require_capability('local/openaichat:viewreports', \context_system::instance());
        $record = $DB->get_record_sql(
            'SELECT COALESCE(SUM(total_tokens), 0) AS tokens, COALESCE(SUM(estimated_cost), 0) AS cost
               FROM {local_openaichat_logs}
              WHERE created_at BETWEEN :fromtime AND :totime',
            ['fromtime' => $from, 'totime' => $to]
        );
        return ['tokens' => (int)$record->tokens, 'cost' => (float)$record->cost];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'tokens' => new external_value(PARAM_INT, 'Tokens'),
            'cost' => new external_value(PARAM_FLOAT, 'Estimated cost'),
        ]);
    }
}
