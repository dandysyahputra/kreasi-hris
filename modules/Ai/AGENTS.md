# Ai module

Purpose: P1 natural-language request pre-filling. The P2 policy assistant/RAG is not built in v1.

Public API: `Contracts\AiProvider`, `DTOs\LeaveRequestDraft`, and AI suggestion events are planned, not implemented yet.

Owns: Prompt templates, redacted prompt logs, and suggestion records (planned, private).

Depends on: Employee and Leave through Contracts only, with minimized data.

Key rules: AI output is a suggestion. It never approves, rejects, or changes balances. Natural-language output only pre-fills a form for user confirmation. Validate structured output before use. Tests use a fake provider; no real API calls. Policy-assistant answers must cite source sections. Logs are redacted.

How to test: `composer test -- --filter=Ai`

Gotchas: No AI provider is chosen for v1. Do not send names, health details, or attachments to an external provider without written owner approval.
