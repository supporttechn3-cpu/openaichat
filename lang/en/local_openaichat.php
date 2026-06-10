<?php
// This file is part of Moodle - https://moodle.org/

/**
 * English strings for local_openaichat.
 *
 * @package    local_openaichat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'OpenAI chat';
$string['openaichat:use'] = 'Use OpenAI chat';
$string['openaichat:manage'] = 'Manage OpenAI chat';
$string['openaichat:viewreports'] = 'View OpenAI chat reports';
$string['setting:apikey'] = 'OpenAI API key';
$string['setting:apikey_desc'] = 'Stored securely by Moodle config. Rotate it regularly.';
$string['setting:chatmodel'] = 'Chat model';
$string['setting:embeddingmodel'] = 'Embedding model';
$string['setting:maxtokens'] = 'Maximum completion tokens';
$string['setting:temperature'] = 'Temperature';
$string['setting:topk'] = 'Top K chunks';
$string['setting:similaritythreshold'] = 'Similarity threshold';
$string['setting:maxcontextchars'] = 'Maximum context size';
$string['setting:ratelimitperminute'] = 'Messages per minute';
$string['setting:ratelimitperday'] = 'Messages per day';
$string['setting:enablewidget'] = 'Enable course chat widget';
$string['setting:enableindexing'] = 'Enable content indexing';
$string['setting:enablepromptguard'] = 'Enable prompt injection guard';
$string['setting:chunkchars'] = 'Chunk size in characters';
$string['setting:chunkoverlap'] = 'Chunk overlap in characters';
$string['chat:title'] = 'Course assistant';
$string['chat:placeholder'] = 'Ask about this course...';
$string['chat:typing'] = 'The assistant is writing...';
$string['chat:error'] = 'The assistant could not respond right now. Please try again.';
$string['close'] = 'Close';
$string['send'] = 'Send';
$string['clearhistory'] = 'Clear history';
$string['historycleared'] = 'History cleared.';
$string['close'] = 'Close';
$string['reports'] = 'OpenAI chat reports';
$string['report:activeusers'] = 'Active users';
$string['report:questions'] = 'Questions';
$string['report:tokens'] = 'Tokens';
$string['report:cost'] = 'Estimated cost';
$string['report:unanswered'] = 'Unanswered questions';
$string['report:failed'] = 'Failed requests';
$string['task:reindex'] = 'Reindex OpenAI chat course content';
$string['missingapikey'] = 'The OpenAI API key is not configured.';
$string['openaierror'] = 'OpenAI request failed.';
$string['promptblocked'] = 'This request appears to be trying to bypass the assistant rules.';
$string['ratelimited'] = 'You have reached the chat rate limit. Please wait before trying again.';
$string['invalidmessage'] = 'The message is empty or too long.';
$string['useexternalservices'] = 'Use Moodle external AJAX services for this plugin.';
$string['privacy:metadata:documents'] = 'Course content chunks indexed for retrieval.';
$string['privacy:metadata:logs'] = 'Chat questions, answers, token usage and estimated cost.';
$string['privacy:metadata:conversations'] = 'Chat conversations by user and course.';
$string['privacy:metadata:messages'] = 'Messages sent by users and the assistant.';
$string['privacy:metadata:userid'] = 'The user ID.';
$string['privacy:metadata:courseid'] = 'The course ID.';
$string['privacy:metadata:question'] = 'The question asked by the user.';
$string['privacy:metadata:answer'] = 'The assistant answer.';
$string['privacy:metadata:message'] = 'The conversation message.';
