<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\repositories;

/**
 * Repository for audit logs and dashboard data.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class log_repository {
    public function log(object $record): int {
        global $DB;
        $record->created_at = $record->created_at ?? time();
        return (int)$DB->insert_record('local_openaichat_logs', $record);
    }

    public function usage_summary(int $from, int $to): array {
        global $DB;
        return [
            'activeusers' => (int)$DB->count_records_sql(
                'SELECT COUNT(DISTINCT userid) FROM {local_openaichat_logs} WHERE created_at BETWEEN :fromtime AND :totime',
                ['fromtime' => $from, 'totime' => $to]
            ),
            'questions' => (int)$DB->count_records_select('local_openaichat_logs', 'created_at BETWEEN ? AND ?', [$from, $to]),
        ];
    }

    public function totals_by_course(int $from, int $to): array {
        global $DB;
        $sql = "SELECT l.courseid, c.fullname, COUNT(l.id) AS questions, SUM(l.total_tokens) AS tokens, SUM(l.estimated_cost) AS cost
                  FROM {local_openaichat_logs} l
                  JOIN {course} c ON c.id = l.courseid
                 WHERE l.created_at BETWEEN :fromtime AND :totime
              GROUP BY l.courseid, c.fullname
              ORDER BY questions DESC";
        return $DB->get_records_sql($sql, ['fromtime' => $from, 'totime' => $to], 0, 100);
    }

    public function quality_summary(int $from, int $to): array {
        global $DB;
        return [
            'unanswered' => (int)$DB->count_records_select('local_openaichat_logs', 'status = ? AND created_at BETWEEN ? AND ?', ['unanswered', $from, $to]),
            'lowconfidence' => (int)$DB->count_records_select('local_openaichat_logs', 'status = ? AND created_at BETWEEN ? AND ?', ['lowconfidence', $from, $to]),
            'failed' => (int)$DB->count_records_select('local_openaichat_logs', 'status = ? AND created_at BETWEEN ? AND ?', ['failed', $from, $to]),
        ];
    }
}
