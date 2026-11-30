# AGENTS.md — HRIS Kreasi Advertising

Instructions for AI coding agents working in this repository. Read this file fully before making changes. The product requirements live in `docs/PRD.md`; when this file and the PRD disagree, stop and ask the owner.

## 1. Project overview

An HRIS for Kreasi Advertising (digital printing and out-of-home advertising company, Indonesia). Employees submit requests (annual leave, sick, marriage, maternity, etc.); line managers and HR approve; the company keeps an auditable record. A small AI layer is planned (policy assistant, natural-language request filling).

- Architecture: **Laravel modular monolith** (one app, one database, one deployment).
- UI language: **Indonesian**. Code, comments, commit messages, and identifiers: **English**.
- Domain terms stay Indonesian where they are the official term (see Glossary).

## 2. Stack

- PHP and Laravel: use the versions already in `composer.json`. Do not upgrade major versions unless asked.
- Testing: **Pest**. Formatting: **Laravel Pint**. Static analysis: **Larastan (PHPStan)**.
- Queue and notifications: Laravel Queue + Notifications.
- Authorization: Laravel Policies; roles/permissions via `spatie/laravel-permission` (confirm before adding the package).
- **To be confirmed by the owner — do not choose on your own:** database engine (MySQL vs PostgreSQL), frontend approach (Blade + Livewire, Filament for the HR admin panel, or other), hosting, AI provider. If a task depends on one of these, ask.

## 3. Commands

Keep these defined as Composer scripts and use them (add them if missing):

```
composer test       # pest
composer lint       # pint (use `pint --test` in CI)
composer analyse    # phpstan/larastan
composer check      # lint + analyse + test — must pass before you finish a task
```

Never claim a task is done without running `composer check` (or the closest available equivalent) and reporting the result honestly, including failures you could not fix.

## 4. Architecture: modular monolith

### 4.1 Layout

```
modules/
  Identity/
  Employee/
  Leave/
  Approval/
  Notification/
  Document/
  Ai/
    ├── AGENTS.md              # short module guide (purpose, public API, rules)
    ├── Actions/               # one class per use case, e.g. SubmitLeaveRequest
    ├── Contracts/             # PUBLIC interfaces other modules may use
    ├── DTOs/                  # PUBLIC data objects crossing module boundaries
    ├── Enums/
    ├── Events/                # PUBLIC domain events
    ├── Http/ (Controllers, Requests, Resources)
    ├── Models/                # PRIVATE to the module
    ├── Policies/
    ├── Providers/             # <Module>ServiceProvider, registered in bootstrap/providers.php
    ├── database/ (migrations, factories, seeders)
    ├── routes/
    ├── resources/views/
    └── tests/
```

Namespace: `Modules\<Module>\...` (PSR-4 mapped in `composer.json`).

### 4.2 Dependency rules (enforced by architecture tests — do not weaken them)

1. A module may use another module **only** through its `Contracts`, `DTOs`, `Enums` (public ones), and `Events`. Never import another module's `Models`, `Actions`, or internal classes.
2. No Eloquent relationships across modules. Store the foreign ID and fetch through the owning module's Contract.
3. No queries against another module's tables, no cross-module joins.
4. Allowed direction of dependency (no cycles):
   - `Identity` ← `Employee` ← `Leave`, `Approval`
   - `Leave` → `Approval`, `Employee`, `Document`, `Notification` (via Contracts/Events)
   - `Ai` → `Leave`/`Employee` via Contracts only, with minimized data (see §8)
   - `Approval` is generic and must not know about `Leave` specifics; it works with an abstract "approvable" subject.
5. Cross-module side effects go through **Events** (queued listeners), not direct calls, unless a synchronous answer is needed (then use a Contract).
6. If a rule seems to force a violation, stop and propose a Contract/Event change instead of bypassing the rule.

Architecture rules live in `tests/Architecture/` (Pest arch tests or Deptrac). When you add a module, add its rules in the same change.

## 5. Coding conventions

- `declare(strict_types=1);` in every PHP file. Type every parameter, return, and property.
- **Business logic lives in Action classes** (`final`, single public `handle()`/`__invoke`), not in controllers, models, or Blade views. Controllers: validate (Form Request) → call Action → return response.
- Use **Form Requests** for validation, **DTOs** for data passed between layers/modules, **Enums** for fixed sets (status, request type category), **Policies** for authorization, **API Resources** for output.
- Wrap multi-step writes in a database transaction.
- Dates: store in UTC, display in `Asia/Jakarta` (confirm the app timezone config). Use Carbon immutable where possible.
- No logic in migrations beyond schema. Never edit a migration that has been merged/deployed; add a new one.
- No `dd()`, `dump()`, `env()` outside config files, or raw SQL built from user input.
- Prefer small, focused classes. Prefer explicit over clever. Follow existing patterns in the module before inventing new ones.
- Comments explain *why*, not *what*.
- Dependencies: do not add Composer/NPM packages without stating why and asking the owner.

## 6. Domain rules (critical — never guess these)

Leave and request rules come from company policy, not from your assumptions. The seed values in `docs/PRD.md` §7 are **defaults pending verification**.

- Request types (`leave_types`) are **data-driven**: quota, deducts-balance flag, required attachment, minimum notice, backdating allowed, tenure requirement, and approval flow are configuration, not hard-coded `if` branches on type names.
- **Leave balance is a ledger.** Never update a balance number in place. Record entries (accrual, usage, reversal, adjustment, expiry); balance = sum of entries. Adjustments require an actor and a reason.
- **Working-day calculation** excludes weekends and holidays from the holiday calendar. It is deterministic, pure, and heavily tested. Never delegate it to an LLM.
- **Status machine** for requests: `draft → submitted → approved | rejected | cancelled`. Allowed transitions are defined in one place and tested. Rejection requires a reason.
- Overlapping requests for the same employee are rejected.
- Approval decisions are immutable history. Changes create new records.
- If the approver is missing or on leave, escalate per configured fallback; do not auto-approve.
- Everything that changes requests, balances, or configuration writes an **audit log** entry (who, what, when, before/after).

## 7. Testing

- Every Action has tests covering the happy path, validation failures, authorization failures, and edge cases.
- Rules in §6 (ledger, working days, status transitions, overlap) need exhaustive unit tests.
- Use factories; no tests that depend on seeded production-like data.
- Fix failing tests by fixing the code, not by weakening or deleting the test. If a test is wrong, explain why in your summary.
- Bug fix = first a failing test that reproduces it.

## 8. Security, privacy, and AI rules

- Health-related data (sick notes, doctor letters, maternity details) is **sensitive**. Restrict by role and Policy; store attachments on a **private** disk, served only through authorized routes; never log their contents.
- Never commit secrets. Use `.env`; keep `.env.example` current (no real values).
- Validate and authorize on the server for every request; do not rely on hidden UI elements.
- **AI module rules:**
  - AI output is a **suggestion**. It never approves, rejects, or changes balances by itself. Natural-language input only pre-fills a form that the user must confirm.
  - Send the provider the **minimum necessary data**. Do not send employee names, health details, or attachments to an external provider unless the owner has approved that data flow in writing. Prefer anonymized or synthetic inputs.
  - Wrap the provider behind a Contract (`Modules\Ai\Contracts\...`) so it can be swapped or faked. Tests use a fake; no real API calls in tests.
  - Validate structured AI output (schema/DTO) before using it; handle malformed or empty output gracefully.
  - Policy-assistant answers must cite the source document section; if no source supports the answer, say so.
  - Log prompts/responses only in a redacted form.

## 9. Workflow for agents

1. **Understand**: read this file, `docs/PRD.md`, and the target module's `AGENTS.md`. Look at similar existing code first.
2. **Plan**: for anything beyond a trivial change, write a short plan (files to touch, tests to add) and confirm assumptions. Ask when a requirement is ambiguous; list assumptions explicitly.
3. **Scope**: one module and one feature per task. Do not refactor unrelated code or touch other modules' internals.
4. **Implement** in small steps with tests alongside.
5. **Verify**: run `composer check`. Fix what you broke.
6. **Report**: summarize what changed, what was tested, what was not, and any open questions or decisions the owner should make.

Do not:
- Invent policy numbers (leave quotas, notice periods) — ask or use the documented defaults and flag them.
- Bypass module boundaries, disable lint/analysis rules, or add `@phpstan-ignore` without justification.
- Delete or rewrite audit/ledger history.
- Run destructive database commands (`migrate:fresh`, truncating tables) against anything other than the local/test database.

## 10. Git and review

- Small, focused commits; message format: `<module>: <imperative summary>` (e.g. `leave: add overlap validation to SubmitLeaveRequest`).
- Each PR/change: description of intent, tests added, and any decisions needing owner input.

## 11. Glossary

| Term | Meaning |
|---|---|
| Cuti tahunan | Annual leave |
| Sakit | Sick leave |
| Izin menikah | Marriage leave |
| Cuti melahirkan | Maternity leave |
| Izin duka | Bereavement leave |
| Atasan langsung | Direct line manager |
| Saldo cuti | Leave balance (derived from ledger) |
| Cuti bersama | Government-designated collective leave day |
| Hari kerja | Working day |
| Pengajuan | A request submitted by an employee |
| HR | Human resources, final verifier/administrator |

## 12. Per-module `AGENTS.md` template

Create `modules/<Module>/AGENTS.md` with:

```
# <Module> module
Purpose: one or two sentences.
Public API: list of Contracts, DTOs, Events, Enums other modules may use.
Owns: tables and models (private).
Depends on: modules and the Contracts used.
Key rules: domain rules specific to this module.
How to test: command(s) for this module's tests.
Gotchas: known pitfalls.
```

(End of file - total 176 lines)