<?php
// This file is part of Moodle - https://moodle.org/

namespace local_openaichat\output;

/**
 * Template context for the floating chat widget.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chat_widget implements \renderable, \templatable {
    /** @var int */
    private $courseid;
    /** @var bool */
    private $open;

    public function __construct(int $courseid, bool $open) {
        $this->courseid = $courseid;
        $this->open = $open;
    }

    public function export_for_template(\renderer_base $output): array {
        return [
            'courseid' => $this->courseid,
            'open' => $this->open,
            'title' => get_string('chat:title', 'local_openaichat'),
            'placeholder' => get_string('chat:placeholder', 'local_openaichat'),
            'send' => get_string('send', 'local_openaichat'),
            'typing' => get_string('chat:typing', 'local_openaichat'),
        ];
    }
}
