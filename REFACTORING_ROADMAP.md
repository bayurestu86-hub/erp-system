# Refactoring Roadmap

This roadmap is intentionally incremental. The existing modular CodeIgniter application and its public routes remain the compatibility baseline until tests prove a safe replacement.

## Working rules

1. Work on a dedicated branch and merge through pull requests.
2. Do not rewrite production tables or delete transaction history as part of cleanup.
3. Add regression tests before changing inventory, formulation, or accounting behavior.
4. Use backward-compatible migrations where practical; document any required operator action.
5. Keep secrets and runtime artifacts out of Git. Rotate any credential that was previously committed.
6. Treat every stock write as a ledger operation: validate, authorize, lock affected balances, write movement and balance changes in one DB transaction, and record actor/reference/time.

## Phases

### P0 — Repository and deployment safety
- [x] Create an isolated refactor branch.
- [x] Ignore local environment files, vendor, node_modules, and generated test output.
- [x] Remove the tracked environment file from the refactor branch and provide a safe template.
- [x] Replace outdated setup documentation.
- [x] Add PHP CI workflow for Composer validation and PHPUnit.
- [ ] Remove runtime/dependency artifacts already tracked by Git after checking deployment assumptions.
- [ ] Rotate any credentials previously committed and review Git history.

### P1 — Baseline and architecture inventory
- [ ] Inventory every module, route, controller, model, migration, seeder, view, and shared library.
- [ ] Document current database schema, foreign keys, indexes, and transaction boundaries.
- [ ] Establish a clean install and upgrade path from a copy of the current database.
- [ ] Record baseline route behavior and key screen workflows.

### P2 — Security and access control
- [ ] Audit authentication, authorization, session lifecycle, password policy, and default accounts.
- [ ] Audit CSRF exclusions endpoint by endpoint; restore CSRF where unnecessary exclusions exist.
- [ ] Enable and verify secure headers, HTTPS policy, upload validation, and safe error handling.
- [ ] Add audit events for sensitive master-data and stock operations.

### P3 — Shared application foundation
- [ ] Standardize request validation, response format, exception handling, logging, and pagination.
- [ ] Introduce focused services for business rules without moving everything into generic abstractions.
- [ ] Standardize naming, strict typing, return types, and dependency boundaries.
- [ ] Remove duplicated query/validation logic only after parity tests exist.

### P4 — ERP transactional domains
- [ ] Chemical master and unit conversion integrity.
- [ ] Chemical warehouse opening balance, receipts, issues, transfers, allocation, adjustment, and return.
- [ ] Formulation master/versioning, recipe detail, formulation inventory, and consumption.
- [ ] Accounting period enforcement across all stock and formulation writes.
- [ ] Locking, idempotency, duplicate prevention, and immutable audit/ledger history.
- [ ] Production integration and material mass-balance workflows.

### P5 — UI, performance, and operations
- [ ] Standardize server-side DataTables, filters, validation feedback, and permissions in views.
- [ ] Review indexes and query plans for high-volume transaction screens.
- [ ] Add import limits, resumability, idempotency, and clear failure reporting.
- [ ] Add backup/restore, deployment, rollback, and operator runbooks.

### P6 — Release gates
- [ ] Unit tests for domain calculations and validations.
- [ ] Integration tests for stock movements and accounting-period rules.
- [ ] Regression tests for imports, transfers, allocations, formulation stock, and role restrictions.
- [ ] Run tests against supported PHP and MariaDB/MySQL versions.
- [ ] Review migration/rollback and reconcile balances before production release.

## Current change set

The first change set only establishes repository hygiene, environment template, current project documentation, and CI. It does not claim that the ERP domain modules have been fully refactored or tested. Domain refactoring proceeds after baseline behavior and schema are mapped.
