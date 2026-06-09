<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Plugin callbacks for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Returns the course context only for real course or module pages.
 *
 * @return context_course|null
 */
function local_openaichat_get_page_course_context(): ?context_course {
    global $COURSE, $PAGE;

    if (empty($COURSE->id) || (int)$COURSE->id === SITEID) {
        return null;
    }

    $pagetype = (string)$PAGE->pagetype;
    $path = $PAGE->url ? $PAGE->url->get_path() : '';
    $iscoursepage = (
        strpos($pagetype, 'course-view-') === 0 ||
        strpos($pagetype, 'mod-') === 0 ||
        preg_match('#/(course|mod)/#', $path) === 1
    );

    if (!$iscoursepage && !empty($PAGE->context)) {
        $iscoursepage = in_array($PAGE->context->contextlevel, [CONTEXT_COURSE, CONTEXT_MODULE], true);
    }

    if (!$iscoursepage) {
        return null;
    }

    return context_course::instance((int)$COURSE->id, IGNORE_MISSING) ?: null;
}
