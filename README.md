# Moodle OpenAI Chat

`local_openaichat` adds a floating course assistant to Moodle 4.5+. It uses OpenAI for chat and embeddings, stores all conversations and token usage, and retrieves answers from indexed course materials through PostgreSQL `pgvector`.

## Requirements

- Moodle 4.5+
- PHP 8.2+
- PostgreSQL 16+
- OpenAI API key
- Optional but recommended: `pgvector`

When `pgvector` is not available, the plugin installs in degraded mode. The widget remains safe, but RAG indexing and semantic answers are disabled until the extension is enabled.

## Installation

1. Place this directory at `local/openaichat`.
2. Enable pgvector in PostgreSQL when possible:

```sql
CREATE EXTENSION IF NOT EXISTS vector;
```

3. Visit Moodle site administration to complete plugin installation.
4. Configure `Site administration > Plugins > Local plugins > OpenAI chat`.
5. Ensure Moodle cron runs frequently. The scheduled task processes indexing queue items daily.

## Configuration

Recommended defaults:

- Chat model: `gpt-4o-mini`
- Embedding model: `text-embedding-3-small`
- Top K: `5`
- Similarity threshold: `0.35`
- Max context chars: `8000`
- Chunk size: `1200`
- Chunk overlap: `160`

## Operations

- Supported content: pages, books, labels, resources, URLs, forums and glossary entries.
- Content changes are captured by Moodle event observers and queued for reindexing.
- Reports are available under `Site administration > Reports > OpenAI chat reports`.
- The dashboard shows active users, questions, token totals, estimated cost and quality signals.

## Security

The plugin validates login, course capability, sesskey, input size and rate limits. A prompt guard blocks common attempts to ignore instructions, reveal prompts, impersonate administrators or expose private data.

## Degraded Mode

If `pgvector` is missing during installation, `local_openaichat_config_state.pgvector_available` is set to `0`. After enabling the extension, run a small upgrade or admin maintenance script to convert `embedding` to `vector(1536)` and create the vector index, then reindex course content.
