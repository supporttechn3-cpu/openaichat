<?php
// This file is part of Moodle - https://moodle.org/

/**
 * Admin settings for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_openaichat', get_string('pluginname', 'local_openaichat'));
    $ADMIN->add('localplugins', $settings);

    $settings->add(new admin_setting_configpasswordunmask(
        'local_openaichat/apikey',
        get_string('setting:apikey', 'local_openaichat'),
        get_string('setting:apikey_desc', 'local_openaichat'),
        ''
    ));
    $settings->add(new admin_setting_configtext('local_openaichat/chatmodel', get_string('setting:chatmodel', 'local_openaichat'), '', 'gpt-4o-mini', PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_openaichat/embeddingmodel', get_string('setting:embeddingmodel', 'local_openaichat'), '', 'text-embedding-3-small', PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_openaichat/maxtokens', get_string('setting:maxtokens', 'local_openaichat'), '', 700, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_openaichat/temperature', get_string('setting:temperature', 'local_openaichat'), '', '0.2', PARAM_FLOAT));
    $settings->add(new admin_setting_configtext('local_openaichat/topk', get_string('setting:topk', 'local_openaichat'), '', 5, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_openaichat/similaritythreshold', get_string('setting:similaritythreshold', 'local_openaichat'), '', '0.35', PARAM_FLOAT));
    $settings->add(new admin_setting_configtext('local_openaichat/maxcontextchars', get_string('setting:maxcontextchars', 'local_openaichat'), '', 8000, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_openaichat/ratelimitperminute', get_string('setting:ratelimitperminute', 'local_openaichat'), '', 6, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_openaichat/ratelimitperday', get_string('setting:ratelimitperday', 'local_openaichat'), '', 120, PARAM_INT));
    $settings->add(new admin_setting_configcheckbox('local_openaichat/enablewidget', get_string('setting:enablewidget', 'local_openaichat'), '', 1));
    $settings->add(new admin_setting_configcheckbox('local_openaichat/enableindexing', get_string('setting:enableindexing', 'local_openaichat'), '', 1));
    $settings->add(new admin_setting_configcheckbox('local_openaichat/enablepromptguard', get_string('setting:enablepromptguard', 'local_openaichat'), '', 1));
    $settings->add(new admin_setting_configtext('local_openaichat/chunkchars', get_string('setting:chunkchars', 'local_openaichat'), '', 1200, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_openaichat/chunkoverlap', get_string('setting:chunkoverlap', 'local_openaichat'), '', 160, PARAM_INT));

    $ADMIN->add('reports', new admin_externalpage(
        'local_openaichat_reports',
        get_string('reports', 'local_openaichat'),
        new moodle_url('/local/openaichat/index.php'),
        'local/openaichat:viewreports'
    ));
}
