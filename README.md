# HRIS Kreasi Advertising

Laravel modular monolith for employee leave requests, approvals, documents, notifications, and a future AI assistant.

## Local setup

Requirements: PHP 8.3, Composer 2, MySQL via Laragon, Node.js for Vite assets.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

## Quality checks

```bash
composer test
composer lint
composer analyse
composer check
```

`composer check` must pass before finishing a task. `tests/Architecture` enforces module boundaries and code conventions.

## Modules

- `Identity`: authentication, users, roles, canonical identity.
- `Employee`: employee profile and employment data.
- `Leave`: request lifecycle, balance ledger, holiday calendar, working-day calculation.
- `Approval`: generic approvable workflow and immutable decisions.
- `Notification`: queued delivery of domain notifications.
- `Document`: private, authorized attachment storage.
- `Ai`: suggestions only; never changes balances or approval decisions.

Each module owns its models and tables. Cross-module access is limited to `Contracts`, `DTOs`, public `Enums`, and `Events`.

## Decisions

- Storage timezone: `UTC`; display timezone: `Asia/Jakarta`.
- UI language: Indonesian.
- Database: MySQL.
- Phase 1 UI: Filament + Livewire. No UI package is installed in Phase 0.
- Policy numbers in `docs/PRD.md` are defaults pending owner verification.

See `AGENTS.md` for the full agent and domain rules.
