# AGENTS.md — HRIS Kreasi Advertising

Instructions for AI coding agents working in this repository. Read this file fully before making changes. The product requirements live in `docs/PRD.md`; when this file and the PRD disagree, stop and ask the owner.

## 1. Project overview

An HRIS for Kreasi Advertising (digital printing and out-of-home advertising company, Indonesia). Employees submit requests (annual leave, sick, marriage, maternity, etc.); the direct approver, admin, or super admin decides; the company keeps an auditable record. AI chat pre-fill is P1; the policy assistant is P2.

- Architecture: **Laravel modular monolith** (one app, one database, one deployment) with six modules: Identity, Employee, Leave, Notification, Document, Ai.
- UI language: **Indonesian**. Code, comments, commit messages, and identifiers: **English**.
- Domain terms stay Indonesian where they are the official term (see Glossary).

## 2. Stack

- PHP and Laravel: use the versions already in `composer.json`. Do not upgrade major versions unless asked.
- Testing: **Pest**. Formatting: **Laravel Pint**. Static analysis: **Larastan (PHPStan)**.
- Queue and notifications: Laravel Queue + Notifications.
- Authorization: Laravel Policies with roles from `Modules\Identity\Enums\UserRole` (`super_admin`, `admin`, `employee`). Do not add `spatie/laravel-permission`.
- Confirmed stack: MySQL, Filament 5 for the admin panel, Livewire for the employee portal, shared hosting, queue driver `database`, cron for `schedule:run` and `queue:work`, polling for in-app notifications. No Redis, Horizon, Reverb, or long-running processes.
- AI provider is not chosen for v1. AI chat pre-fill is P1; the policy assistant/RAG is P2.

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
    Approval/          # approval lifecycle inside Leave per PRD §9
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
2. No Eloquent relationships across modules. Store the foreign ID and fetch through the owning module's Contract. The only explicit exception is `App\Models\User` ↔ `Modules\Employee\Models\Employee` (`user()` / `employee()`).
3. No queries against another module's tables, no cross-module joins.
4. The `app/` shell calls module business logic only through Contracts. `App\Filament`, `App\Policies`, and `App\Providers` may reference module Models for forms, tables, policies, and bindings; other `app/` code may not.
5. Allowed direction of dependency (no cycles):
   - `Identity` ← `Employee` ← `Leave`
   - `Leave` → `Employee`, `Document`, `Notification` (via Contracts/Events)
   - `Ai` → `Leave`/`Employee` via Contracts only, with minimized data (see §8)
   - Approval lifecycle lives in `Modules\Leave\Approval` per PRD §9; it is not a separate module.
6. Cross-module side effects go through **Events** (queued listeners), not direct calls, unless a synchronous answer is needed (then use a Contract).
7. If a rule seems to force a violation, stop and propose a Contract/Event change instead of bypassing the rule.

Architecture rules live in `tests/Architecture/` (Pest arch tests or Deptrac). When you add a module, add its rules in the same change.

## 5. Coding conventions

- `declare(strict_types=1);` in every PHP file under `app/`, `modules/`, `database/`, and `tests/`. Framework-owned `config/`, `bootstrap/`, and `routes/` are exempt. Type every parameter, return, and property.
- **Business logic lives in Action classes** (`final`, single public `handle()`/`__invoke`), not in controllers, models, or Blade views. Controllers: validate (Form Request) → call Action → return response.
- Use **Form Requests** for validation, **DTOs** for data passed between layers/modules, **Enums** for fixed sets (status, request type category), **Policies** for authorization, **API Resources** for output.
- Wrap multi-step writes in a database transaction.
- Dates: store in UTC, display in the timezone from `config('app.display_timezone')` (default `Asia/Jakarta`). Do not hard-code timezone strings in domain code. Use Carbon immutable where possible.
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
- **Status machine** for requests: `draft → submitted → approved | rejected | cancelled`. Requests are created directly as `submitted`; there is no user-facing draft. Allowed transitions are defined in one place and tested. Rejection requires a reason.
- Overlapping requests for the same employee are rejected.
- Approval decisions are immutable history. Changes create new records.
- Approval is one step: the request goes to `employees.approver_id`. Admin may decide on behalf of an approver only with a mandatory note of who was contacted and through which channel; nobody decides their own request.
- If `employees.approver_id` is missing or resolves to the requester, the request goes to super admin. There are no escalation chains and no auto-approval.
- Annual leave expiry is recorded as a ledger entry before each new grant. Default assumptions are 3 months → 6 days and each anniversary from 12 months → 12 days; no carry-over. Treat these defaults as pending owner sign-off.
- Notifications use Laravel's built-in `notifications` table only; there are no delivery-log or preference tables.
- Holiday calendar is manual-first. Optional API sync is manual only (Artisan command or admin button), never scheduled, and never overwrites manually created rows.
- Demo super admin seeding is limited to `local`/`testing`. Production super admins are created with an explicit Artisan command; no hard-coded production password.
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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
