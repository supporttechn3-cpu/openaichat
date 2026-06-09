<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Native admin reports for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_openaichat\repositories\log_repository;

admin_externalpage_setup('local_openaichat_reports');
require_capability('local/openaichat:viewreports', context_system::instance());

$from = optional_param('from', time() - WEEKSECS, PARAM_INT);
$to = optional_param('to', time(), PARAM_INT);
$repo = new log_repository();
$summary = $repo->usage_summary($from, $to);
$quality = $repo->quality_summary($from, $to);
$courses = $repo->totals_by_course($from, $to);

$PAGE->set_url(new moodle_url('/local/openaichat/index.php'));
$PAGE->set_title(get_string('reports', 'local_openaichat'));
$PAGE->set_heading(get_string('reports', 'local_openaichat'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reports', 'local_openaichat'));

echo html_writer::start_div('local-openaichat-report-summary');
echo html_writer::tag('p', get_string('report:activeusers', 'local_openaichat') . ': ' . $summary['activeusers']);
echo html_writer::tag('p', get_string('report:questions', 'local_openaichat') . ': ' . $summary['questions']);
echo html_writer::tag('p', get_string('report:unanswered', 'local_openaichat') . ': ' . $quality['unanswered']);
echo html_writer::tag('p', get_string('report:failed', 'local_openaichat') . ': ' . $quality['failed']);
echo html_writer::end_div();

$table = new html_table();
$table->head = [
    get_string('course'),
    get_string('report:questions', 'local_openaichat'),
    get_string('report:tokens', 'local_openaichat'),
    get_string('report:cost', 'local_openaichat'),
];
foreach ($courses as $course) {
    $table->data[] = [
        format_string($course->fullname),
        (int)$course->questions,
        (int)$course->tokens,
        format_float((float)$course->cost, 6),
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
