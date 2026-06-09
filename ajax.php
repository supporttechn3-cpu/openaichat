<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Compatibility AJAX endpoint. AMD modules use core/ajax services by default.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login();
require_sesskey();

throw new moodle_exception('useexternalservices', 'local_openaichat');
