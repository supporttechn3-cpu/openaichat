<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Upgrade hooks for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Runs plugin upgrades.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_openaichat_upgrade(int $oldversion): bool {
    return true;
}
