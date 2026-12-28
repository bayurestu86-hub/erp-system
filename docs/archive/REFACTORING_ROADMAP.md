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
- [x] Remove tracked root dependency artifacts (`vendor`, `node_modules`, and the stray Composer vendor submodule); runtime assets under `public/falcon/vendors` remain.
- [ ] Rotate any credentials previously committed and review Git history.

### P1 — Baseline and architecture inventory
- [ ] Inventory every module, route, controller, model, migration, seeder, view, and shared library.
- [ ] Document current database schema, foreign keys, indexes, and transaction boundaries.
- [ ] Establish a clean install and upgrade path from a copy of the current database.
- [ ] Record baseline route behavior and key screen workflows.

### P2 — Security and access control
- [x] Remove predictable seeded credentials; require deployment-provided bootstrap administrator credentials.\n- [x] Require POST + CSRF for logout and enforce a 12-character minimum for newly registered passwords.\n- [x] Set production cookies Secure and enable CodeIgniter secure response headers.\n- [ ] Complete authentication, authorization, session lifecycle, and account-management audit.
- [ ] Audit CSRF exclusions endpoint by endpoint; restore CSRF where unnecessary exclusions exist.
- [ ] Enable and verify secure headers, HTTPS policy, upload validation, and safe error handling.
- [ ] Add audit events for sensitive master-data and stock operations.

### P3 — Shared application foundation
- [ ] Standardize request validation, response format, exception handling, logging, and pagination.
- [ ] Introduce focused services for business rules without moving everything into generic abstractions.
- [ ] Standardize naming, strict typing, return types, and dependency boundaries.
- [ ] Remove duplicated query/validation logic only after parity tests exist.

### P4 — ERP transactional domains
- [x] Require a non-empty reference for chemical allocate/release transactions and edits.\n- [x] Lock chemical movement rows (and transfer pairs) in deterministic ID order before edits/deletes to reject stale concurrent operations.\n- [ ] Chemical master and unit conversion integrity.
- [ ] Chemical warehouse opening balance, receipts, issues, transfers, allocation, adjustment, and return.
- [x] Production consumption decrements both aggregate chemical allocated stock and per-reference allocation rows oldest-first; the operation rejects a ledger/aggregate mismatch.\n- [ ] Confirm the FIFO allocation-consumption policy and reconcile legacy balances before deployment.\n- [ ] Formulation master/versioning, recipe detail, formulation inventory, and consumption regression tests.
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

The foundation/security pass now includes repository hygiene, environment template, updated setup documentation, PHP CI, safer bootstrap credentials, POST+CSRF logout, production-secure cookies, secure response headers, required allocation references, and deterministic row locks for chemical movement edits/deletes.

The CI workflow has passed Composer validation and the existing 5-test suite on PHP 8.2 and 8.3 after installing PCOV. These tests are still framework starter tests; they do not yet prove chemical warehouse or formulation transaction correctness. Domain refactoring continues with migration/schema mapping and dedicated regression tests.
