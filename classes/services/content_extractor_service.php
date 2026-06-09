<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\services;

/**
 * Extracts supported Moodle activity content into text documents.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content_extractor_service {
    public function extract_from_cmid(int $cmid): array {
        global $DB;

        $cm = get_coursemodule_from_id(null, $cmid, 0, false, MUST_EXIST);
        $module = $DB->get_record('modules', ['id' => $cm->module], '*', MUST_EXIST);
        $name = $module->name;

        if (!in_array($name, ['page', 'book', 'label', 'resource', 'url', 'forum', 'glossary'], true)) {
            return [];
        }

        $method = 'extract_' . $name;
        return method_exists($this, $method) ? $this->{$method}($cm) : [];
    }

    private function extract_page(object $cm): array {
        global $DB;
        $page = $DB->get_record('page', ['id' => $cm->instance], '*', MUST_EXIST);
        return [$this->doc($cm, 'page', $page->name, $page->content ?? '', (string)$page->id, (int)$page->timemodified)];
    }

    private function extract_book(object $cm): array {
        global $DB;
        $book = $DB->get_record('book', ['id' => $cm->instance], '*', MUST_EXIST);
        $chapters = $DB->get_records('book_chapters', ['bookid' => $book->id, 'hidden' => 0], 'pagenum ASC');
        $docs = [];
        foreach ($chapters as $chapter) {
            $docs[] = $this->doc($cm, 'book', $book->name . ': ' . $chapter->title, $chapter->content ?? '', (string)$chapter->id, (int)$chapter->timemodified);
        }
        return $docs;
    }

    private function extract_label(object $cm): array {
        global $DB;
        $label = $DB->get_record('label', ['id' => $cm->instance], '*', MUST_EXIST);
        return [$this->doc($cm, 'label', $label->name, $label->intro ?? '', (string)$label->id, (int)$label->timemodified)];
    }

    private function extract_resource(object $cm): array {
        global $DB;
        $resource = $DB->get_record('resource', ['id' => $cm->instance], '*', MUST_EXIST);
        return [$this->doc($cm, 'resource', $resource->name, $resource->intro ?? '', (string)$resource->id, (int)$resource->timemodified)];
    }

    private function extract_url(object $cm): array {
        global $DB;
        $url = $DB->get_record('url', ['id' => $cm->instance], '*', MUST_EXIST);
        $text = trim(($url->intro ?? '') . "\n" . ($url->externalurl ?? ''));
        return [$this->doc($cm, 'url', $url->name, $text, (string)$url->id, (int)$url->timemodified)];
    }

    private function extract_forum(object $cm): array {
        global $DB;
        $forum = $DB->get_record('forum', ['id' => $cm->instance], '*', MUST_EXIST);
        $sql = "SELECT p.id, d.name, p.subject, p.message, p.modified
                  FROM {forum_discussions} d
                  JOIN {forum_posts} p ON p.discussion = d.id
                 WHERE d.forum = :forumid";
        $posts = $DB->get_records_sql($sql, ['forumid' => $forum->id]);
        $docs = [];
        foreach ($posts as $post) {
            $docs[] = $this->doc($cm, 'forum', $forum->name . ': ' . ($post->subject ?: $post->name), $post->message ?? '', (string)$post->id, (int)$post->modified);
        }
        return $docs;
    }

    private function extract_glossary(object $cm): array {
        global $DB;
        $glossary = $DB->get_record('glossary', ['id' => $cm->instance], '*', MUST_EXIST);
        $entries = $DB->get_records('glossary_entries', ['glossaryid' => $glossary->id, 'approved' => 1]);
        $docs = [];
        foreach ($entries as $entry) {
            $docs[] = $this->doc($cm, 'glossary', $entry->concept, $entry->definition ?? '', (string)$entry->id, (int)$entry->timemodified);
        }
        return $docs;
    }

    private function doc(object $cm, string $doctype, string $title, string $rawtext, string $sourceid, int $timemodified): object {
        return (object)[
            'courseid' => (int)$cm->course,
            'cmid' => (int)$cm->id,
            'doctype' => $doctype,
            'title' => format_string($title),
            'rawtext' => $this->normalise($rawtext),
            'sourceid' => $sourceid,
            'timemodified' => $timemodified,
        ];
    }

    private function normalise(string $text): string {
        $text = html_to_text($text, 0, false);
        $text = preg_replace('/\s+/u', ' ', $text);
        return trim((string)$text);
    }
}
