# Ai module

Purpose: Policy-assistant answers and natural-language request pre-filling. Output is always a suggestion.

Public API: `Contracts\AiProvider`, `DTOs\LeaveRequestDraft`, and AI suggestion events.

Owns: Prompt templates, redacted prompt logs, and suggestion records (private).

Depends on: Employee and Leave through Contracts only, with minimized data.

Key rules: AI never approves, rejects, or changes balances. Natural-language output only pre-fills a form for user confirmation. Validate structured output before use. Tests use a fake provider; no real API calls. Policy answers cite source sections. Logs are redacted.

How to test: `composer test -- --filter=Ai`

Gotchas: Do not send names, health details, or attachments to an external provider without written owner approval.
