# Ai module

Purpose: P1 natural-language request pre-filling through a local parser or OpenCode Big Pickle. The P2 policy assistant/RAG is not built in v1.

Public API: `Contracts\AiLeaveRequestPrefillContract` and `DTOs\AiLeaveRequestPrefillData`.

Owns: Prompt templates, redacted prompt logs, and suggestion records (planned, private).

Depends on: Employee and Leave through Contracts only, with minimized data.

Key rules: AI output is a suggestion. It never approves, rejects, or changes balances. Natural-language output only pre-fills a form for user confirmation. External provider requests use redacted text only; never send employee records or attachments. Validate structured output before use. Tests fake HTTP and never call a real API. Policy-assistant answers must cite source sections. Logs are redacted.

How to test: `composer test -- --filter=Ai`

Gotchas: OpenCode is opt-in with `AI_PREFILL_PROVIDER=opencode`; set its API key in `.env`, never in source control. The default provider is local. Do not send names, health details, or attachments to an external provider without written owner approval.
