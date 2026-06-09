# Sequence Diagrams

## Course Module Indexing

```mermaid
sequenceDiagram
    participant Moodle
    participant Observer
    participant Queue
    participant Cron
    participant OpenAI
    participant DB

    Moodle->>Observer: course_module_created/updated
    Observer->>Queue: enqueue reindex(cmid)
    Cron->>Queue: read pending jobs
    Cron->>DB: extract Moodle content
    Cron->>Cron: clean and chunk text
    Cron->>OpenAI: create embeddings
    Cron->>DB: save chunks and vectors
```

## Chat With RAG

```mermaid
sequenceDiagram
    participant User
    participant Widget
    participant External
    participant RAG
    participant OpenAI
    participant Logs

    User->>Widget: ask question
    Widget->>External: local_openaichat_send_message
    External->>External: validate sesskey, login, capability, rate limit
    External->>RAG: retrieve course context
    RAG->>OpenAI: query embedding
    RAG->>RAG: vector similarity search
    External->>OpenAI: chat completion with context
    External->>Logs: store trace, tokens and cost
    External->>Widget: answer
```

## Daily Reindex

```mermaid
sequenceDiagram
    participant Cron
    participant Queue
    participant Indexer
    participant DB

    Cron->>Queue: get pending jobs
    Queue->>Indexer: reindex or delete cmid
    Indexer->>DB: replace affected chunks
    Cron->>DB: update last_reindex state
```

## Degraded Mode

```mermaid
sequenceDiagram
    participant Installer
    participant DB
    participant Admin
    participant Chat

    Installer->>DB: check pg_extension vector
    DB-->>Installer: missing
    Installer->>DB: pgvector_available = 0
    Chat->>Chat: skip vector search
    Chat-->>Admin: course materials unavailable for RAG
    Admin->>DB: CREATE EXTENSION vector
```
