# Moodle OpenAI Chat

`local_openaichat` adds a floating course assistant to Moodle 4.5+. The current active mode uses OpenAI directly for chat responses, stores conversations and token usage, and injects basic Moodle context such as user, role, course and recent conversation history.

RAG/indexing classes may still exist in the codebase for compatibility with earlier iterations, but they are not part of the active response flow.

## Requirements

- Moodle 4.5+
- PHP 8.2+
- OpenAI API key

## Installation

1. Place this directory at `local/openaichat`.
2. Visit Moodle site administration to complete plugin installation.
3. Configure `Site administration > Plugins > Local plugins > OpenAI chat`.
4. Purge Moodle caches after changing AMD, hooks or settings.

## Configuration

Recommended defaults:

- Chat model: `gpt-4o-mini`
- Max tokens: `700`
- Temperature: `0.2`
- Messages per minute: `6`
- Messages per day: `120`

## Behaviour

- The widget appears in course and module pages for users with `local/openaichat:use`.
- The assistant answers with OpenAI using Moodle context and the last 10 messages.
- The assistant does not claim to have read course files, activities or resources unless the user explicitly provides that content in the conversation.
- If the user asks about course-specific material that is not present in the conversation, the assistant asks the user to share the relevant fragment, instruction or topic.
- The assistant should not complete graded assignments or assessments directly.

## Reports

Reports are available under `Site administration > Reports > OpenAI chat reports` and include usage, token totals, estimated cost and basic quality signals.

## Security

The plugin validates login, course capability, sesskey, input size and rate limits. A prompt guard blocks common attempts to ignore instructions, reveal prompts, impersonate administrators or expose private data.
