<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\privacy;

use core_privacy\local\metadata\collection;

/**
 * Privacy provider for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_openaichat_logs', [
            'userid' => 'privacy:metadata:userid',
            'courseid' => 'privacy:metadata:courseid',
            'question' => 'privacy:metadata:question',
            'answer' => 'privacy:metadata:answer',
        ], 'privacy:metadata:logs');
        $collection->add_database_table('local_openaichat_conversations', [
            'userid' => 'privacy:metadata:userid',
            'courseid' => 'privacy:metadata:courseid',
        ], 'privacy:metadata:conversations');
        $collection->add_database_table('local_openaichat_messages', [
            'userid' => 'privacy:metadata:userid',
            'message' => 'privacy:metadata:message',
        ], 'privacy:metadata:messages');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): \core_privacy\local\request\contextlist {
        $contextlist = new \core_privacy\local\request\contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course} c ON c.id = ctx.instanceid AND ctx.contextlevel = :contextcourse
                  JOIN {local_openaichat_conversations} conv ON conv.courseid = c.id
                 WHERE conv.userid = :userid";
        $contextlist->add_from_sql($sql, ['contextcourse' => CONTEXT_COURSE, 'userid' => $userid]);
        return $contextlist;
    }

    public static function export_user_data(\core_privacy\local\request\approved_contextlist $contextlist): void {
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
    }

    public static function delete_data_for_user(\core_privacy\local\request\approved_contextlist $contextlist): void {
    }
}
