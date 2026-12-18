# Security and Transaction Audit

Audit scope: repository source on `refactor/erp-foundation`. This is a code review, not a production penetration test or a live database reconciliation.

## Implemented in this branch

- The tracked root `.env` is removed from this branch and a sanitized `.env.example` is provided. The ignore rules now cover `.env`, dependency folders, and generated test output.
- Root `vendor/` and `node_modules/` artifacts, including the stray Composer vendor submodule, are removed from source control. Runtime assets in `public/falcon/vendors/` are retained.
- Logout is now a POST route with a CSRF token in the navbar form.
- New self-registered passwords and UserModel password validation require at least 12 characters.
- AdminSeeder no longer creates known public default credentials. It requires deployment-provided bootstrap admin environment values and does not overwrite an existing account.
- Cookie Secure defaults on in production.
- CodeIgniter SecureHeaders filter is enabled globally.
- Chemical allocate/release movements and their edits require a non-empty recipe/document reference.
- Chemical movement edits/deletes lock the movement and transfer counterpart in ascending ID order, then compare the locked rows with the pre-validation snapshot. Stale concurrent requests are rejected instead of applying a second reversal.

## Remaining security work

1. **Credential rotation and Git history:** the original `.env` remains on `main` and in historical commits. Rotate any credentials ever committed. Consider a coordinated history rewrite only after collaborators and deployments are prepared.
2. **CSRF exceptions:** `app/Config/Filters.php` exempts heartbeat and several POST DataTables endpoints. Confirm each is strictly read-only and does not trigger state changes; prefer sending the CSRF token from AJAX rather than broad exclusions.
3. **Authorization matrix:** review every module route and every controller action against the intended roles. Route filters are the primary enforcement point, but verify there are no alternate entry points.
4. **Authentication hardening:** add login and unlock throttling, account lockout/audit events, password reset/change workflows, and session invalidation when a user's role/status/password changes.
5. **Uploads:** review MIME detection, extension allowlists, storage outside the public web root, random file names, size limits, and download authorization for every module.

## Warehouse transaction review

### Positive controls observed

- Chemical stock writes run in database transactions.
- Stock rows are locked with `FOR UPDATE` before quantity decisions.
- Balance updates use conditional SQL predicates to prevent Available from becoming negative.
- Transfers write source and destination movements together and use a shared movement-group identifier.
- Formulation allocation records are separated by warehouse, period, chemical, and formulation reference.
- Accounting period write checks are called before new stock movement writes.
- Movement history records user and transaction metadata.\n- Production consumption now locks chemical rows in stable chemical-ID order, consumes outstanding allocation detail rows oldest-first, decrements both detail and aggregate allocated balances, and blocks production if the per-reference detail total does not reconcile with the aggregate.

### Remaining items before production approval

- Add integration tests for receipt, issue, transfer in both directions, allocation/release by reference, adjustment, rollback, duplicate submissions, and concurrent edits/deletes.
- Review `ensurePeriodBalances()` and opening-balance propagation under concurrent requests; ensure period initialization is idempotent and locking is consistent.
- Verify transfer counterpart rows are immutable as a pair across every edit/delete and import path.\n- Confirm the oldest-allocation-first policy with warehouse/production users. Before deployment, reconcile any historical mismatch created by earlier production runs that reduced aggregate allocated stock without reducing per-reference allocation rows; the new guard intentionally blocks production when these totals differ.
- Reconcile cached period balances against movement-ledger sums on a restored production-like database.
- Verify quantity precision, unit conversions, expiry/batch metadata, and formulation-to-chemical consumption calculations with representative textile recipes.
- Review the movement update/delete behavior for each movement type, especially allocation/release and transfer pairs, with tests before widening permissions.

## Test status

The GitHub Actions workflow now installs PCOV because PHPUnit is configured to fail on warnings and reports a warning when no coverage driver is available. Composer validation and the existing 5 framework starter tests passed on PHP 8.2 and PHP 8.3. Those tests do not yet cover the ERP stock domain.
