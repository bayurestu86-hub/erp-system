# Process Chemical Requirement, Issue, Consumption & Reconciliation

Status: design baseline for implementation
Branch: `refactor/erp-foundation`

## 1. Purpose

Extend process-scoped chemical allocation without changing the legacy formulation-reference workflow. Every production chemical transaction must be traceable to one exact `production_batch_processes.id`.

The workflow must keep these quantities separate:

1. **Theoretical requirement** — calculated from the exact formulation version and process-lot production basis.
2. **Allocated quantity** — reserved warehouse balance; still physically in the warehouse.
3. **Issued quantity** — physically transferred out of warehouse custody to production.
4. **Actual consumed quantity** — chemical confirmed as used by the process.
5. **Returned quantity** — unused chemical physically returned to warehouse.
6. **Loss / variance** — quantity not consumed and not returned, requiring reason and approval.

Allocation is not issue. Issue is not consumption. A return is not a negative consumption entry.

## 2. Existing schema facts

- Process identity: `production_batch_processes.id`.
- Exact formulation version: `production_batch_processes.formulation_detail_id`.
- Formula items: `finishing_formulation_items.detail_version_id`, `chemical_id`, `dosage`, `dosage_unit`, `sequence`.
- Process fabric basis: `production_batch_process_lots.planned_length_m`, `planned_weight_kg`, and their actual counterparts.
- Formula dosage is stored as a free-text unit (VARCHAR 30). The UI currently offers values including `g/L`, `%`, `% owf`, `g/m2`, `g/m²`, `ml/L`, plus inventory units. Existing data may contain additional free-text values.
- Fabric width, bath volume / liquor ratio, and a normalized dosage basis are not stored on the process-lot record.
- Warehouse period stock is stored in `chemical_warehouse_period_stocks`; reservations are in `chemical_warehouse_period_allocations`; movements are in `chemical_stock_movements`.
- Existing movement history must remain intact. Legacy rows with NULL `production_batch_process_id` must not be auto-linked.

## 3. Safe theoretical requirement rules

The calculation service must normalize the unit string and use an explicit allow-list. It must never infer a basis from a chemical name, process name, or free-text note.

| Formula unit | Required production basis | Calculation | Readiness |
|---|---|---|---|
| `g/m` | process actual/planned length in m | dosage × length ÷ 1,000 = kg | Supported after explicit unit registration |
| `g/kg` | process actual/planned fabric weight in kg | dosage × weight ÷ 1,000 = kg | Supported after explicit unit registration |
| `% owf` | fabric weight in kg | dosage ÷ 100 × fabric weight | Supported only when explicitly confirmed as mass % owf |
| `g/m²`, `g/m2` | length and fabric width in m | dosage × length × width ÷ 1,000 = kg | Block until width is captured and unit semantics confirmed |
| `g/L` | bath volume in L | dosage × bath volume ÷ 1,000 = kg | Block until bath volume is captured |
| `ml/L` | bath volume in L | dosage × bath volume ÷ 1,000 = L | Block until bath volume and stock-unit compatibility are known |
| `%` | explicit percentage basis and reference quantity | basis-specific | Block; percent alone is ambiguous |
| `KG`, `G`, `L`, `ML`, `PCS`, `UNIT` | explicit fixed-per-batch or per-lot semantics | basis-specific | Block until master data defines the meaning |

The service must return a calculation status and reason for every formula item. Unsupported or incomplete bases must be marked **Needs input**, never silently skipped or estimated.

### Unit conversion

- Convert only through explicit, approved conversion rules.
- Do not convert mass to volume without a chemical-specific density record at a defined temperature/reference condition.
- Do not treat `g/L` as `g/kg`, or `g/m²` as `g/m`.
- Do not combine quantities whose units differ.
- Keep the original dosage and dosage unit in the calculation snapshot for audit.
- Round only for display and warehouse issue precision; retain calculation precision internally.

## 4. Production quantity source and status

For each process-lot relation:

- Planned calculation uses `planned_length_m` or `planned_weight_kg`.
- Actual calculation uses `actual_length_m` or `actual_weight_kg` only after those values are recorded and validated.
- Actual quantity must not fall back silently to planned quantity.
- Null, zero, or incompatible production basis blocks the affected formula line.
- Aggregate process basis is the sum of eligible process-lot values, with the source lot identity retained in the calculation detail.

## 5. Proposed persistence model

Implementation should introduce immutable calculation snapshots and transaction records rather than repeatedly deriving historical requirements from a mutable master.

### 5.1 Requirement run

Proposed `production_process_chemical_requirements`:

- `id`
- `production_batch_process_id`
- `formulation_detail_id`
- `calculation_basis` (`planned` / `actual`)
- `calculation_version`
- `status` (`ready` / `needs_input` / `superseded`)
- `basis_snapshot_json` (per-lot quantities and any width/bath inputs)
- `created_by`, `created_at`

Unique/current semantics must allow recalculation without overwriting earlier snapshots.

### 5.2 Requirement lines

Proposed `production_process_chemical_requirement_lines`:

- `id`, `requirement_id`, `chemical_id`
- `source_formulation_item_id`
- `dosage_snapshot`, `dosage_unit_snapshot`
- `required_quantity`, `required_unit` (nullable when blocked)
- `calculation_status`, `calculation_note`
- `created_at`

### 5.3 Physical issue

Proposed `production_process_chemical_issues`:

- `id`, `production_batch_process_id`, `warehouse_id`, `period_id`
- `chemical_id`, `allocation_id`
- `issued_quantity`, `unit`
- `movement_id` (link to immutable warehouse movement)
- `issued_by`, `issued_at`, `note`

Issue transaction must lock process, allocation, and period stock; ensure the process and accounting period are writable; ensure issued quantity does not exceed the remaining allocation; then atomically reduce both allocated balance and physical warehouse quantity and insert an `out` production movement with process identity. Roll back all changes on any failure.

### 5.4 Consumption / return / loss

Use a separate process usage ledger with event types:

- `consume`: confirmed quantity used by process.
- `return`: unused issued chemical physically returned to warehouse; this must also create an inbound warehouse movement and increase on-hand stock.
- `loss`: measured/approved loss or variance; requires reason, operator, timestamp, and approval policy.

Each event references the issue record and exact process ID. Cumulative consume + return + approved loss must not exceed issued quantity. Partial events are allowed. Corrections should be compensating events, not destructive edits to posted history.

## 6. Mass balance definitions

For one process and chemical, in one normalized unit:

- `Issued = sum(issue events)`
- `Consumed = sum(consume events)`
- `Returned = sum(return events)`
- `Loss = sum(approved loss events)`
- `Unreconciled = Issued - Consumed - Returned - Loss`

A negative unreconciled balance is a hard integrity error. A positive unreconciled balance is pending reconciliation, not automatically loss.

Warehouse on-hand is reduced on issue and increased on physical return. Consumption and loss do not make another warehouse stock adjustment because the chemical has already left warehouse custody.

## 7. Required controls

- Every process issue/usage/return/loss has a non-null process ID.
- Every issue references an allocation and matching warehouse, period, chemical, and unit.
- Issue quantity cannot exceed process allocation remaining.
- Return quantity cannot exceed issued quantity less previous consume/return/loss.
- No cross-unit arithmetic.
- Closed accounting periods are read-only.
- Lock rows in a consistent order to reduce deadlocks.
- Use database transactions for all multi-table balance changes.
- Keep actor, timestamp, source movement, reason, and reference.
- Prevent legacy edit/delete endpoints from changing process-linked movement history.
- Period rollover must preserve open process allocations; issue/return movement history remains in its originating period.
- No automatic FIFO assignment or backfilling of legacy NULL process IDs.

## 8. Implementation sequence

1. Add normalized dosage basis metadata and an explicit unit/basis registry; audit existing formulation unit values before enabling calculations.
2. Capture missing process inputs only where needed (e.g. width, bath volume, liquor ratio), with units and source.
3. Implement requirement calculation snapshots with blocked-line reporting and tests for each supported formula.
4. Implement issue-from-allocation with atomic warehouse stock and allocation updates.
5. Implement actual consumption, physical return, and approved loss events.
6. Add per-process chemical mass-balance dashboard and shift/operator handover.
7. Add MySQL integration tests for concurrency, rollback, period locks, rounding, and cross-process isolation.

## 9. Explicit non-goals for the first issue release

- Do not auto-convert `g/L`, `ml/L`, or `g/m²` without the missing basis data.
- Do not assume all percent values mean `% owf`.
- Do not auto-post loss from a positive unreconciled balance.
- Do not delete or rewrite old movement rows.
- Do not use formulation-reference text as a substitute for process identity.


## 10. Dosage unit registry migration (implemented)

Migration `2026-12-24-120000_CreateChemicalDosageUnitRegistry.php` creates `chemical_dosage_unit_rules`.

- Existing `finishing_formulation_items.dosage_unit` text values are preserved as-is.
- Seeded unit keys are normalized for lookup (lowercase); display labels preserve familiar notation.
- Seeded rules start at `needs_review`. No seeded rule is enabled for production calculations.
- `g/m`, `g/kg`, `% owf`, `g/m2`, `g/m²`, `g/L`, `ml/L`, and ambiguous `%` are registered with their intended basis and required inputs.
- Ambiguous `%` uses `blocked_ambiguous`.
- Fixed inventory units (`kg`, `g`, `L`, `mL`, `pcs`, `unit`) are intentionally not treated as dosage formulas until their per-batch/per-lot semantics are defined.
- Activating a rule requires review of formulation meaning and compatibility with the chemical's stock unit. No density-based mass/volume conversion is implied.

This migration is metadata groundwork only. It does not yet calculate requirements, alter existing formulation records, or post stock movements.


## 11. Strict calculator (implemented)

`Modules/Warehouse/Libraries/ChemicalDosageCalculator.php` provides a pure calculation function for the registered methods:

- `linear_dosage`: dosage × process length.
- `weight_dosage`: dosage × process fabric weight.
- `owf_percent`: percentage × process fabric weight ÷ 100.
- `area_dosage`: dosage × length × fabric width.
- `bath_concentration`: dosage × bath volume.
- `blocked_ambiguous`: always returns `needs_input`.

Safety behavior:

- A rule must have `status=active`; otherwise calculation returns `needs_input`.
- Missing, zero, negative, non-numeric, or non-finite basis values are rejected.
- Ambiguous and unknown methods never produce a numeric requirement.
- The calculator does not round, update inventory, or convert between mass and volume.
- Result units remain the rule's declared unit. The caller must verify compatibility with the chemical's warehouse stock unit before displaying a usable requirement or allowing issue.
- It is a pure service; no database transaction or production requirement snapshot is created by this class yet.


## 12. Read-only requirement preview

The first process-level preview is available at `/warehouse/process-chemical-requirements/{process_id}` and is linked from the Process Chemical Allocation page.

- It loads formulation lines using the process's exact `formulation_detail_id` and `finishing_formulation_items.detail_version_id`.
- It supports Planned Basis and Actual Basis views. Actual mode uses only actual process-lot values; it does not silently fall back to planned values.
- It aggregates length or weight across every Fabric Lot assigned to that process.
- It displays each formulation chemical line separately, retaining its dosage unit and sequence order.
- Registry rules still in `needs_review` remain blocked by the calculator. Unregistered or ambiguous units remain blocked.
- `g/m²` is blocked until verified fabric width is available. `g/L` and `ml/L` are blocked until bath volume is recorded.
- A mathematically calculated quantity is labeled `calculated_unverified`, not ready: stock-unit compatibility against the selected warehouse/period has not yet been verified.
- The preview is read-only. It does not create requirement snapshots, allocate stock, issue stock, or change inventory.

This is a preview stage only. Next work is immutable requirement-run snapshots, explicit unit compatibility checks, and a review/approval path for activating dosage rules. Actual-use, return, loss, and reconciliation ledgers remain separate future stages.


## 13. Immutable requirement snapshots

Added append-only run and line tables:

- `process_chemical_requirement_runs`: run code, process ID, exact formulation detail ID, planned/actual basis mode, summary status and line counts, process snapshot JSON, and Fabric Lot/basis snapshot JSON.
- `process_chemical_requirement_run_lines`: one row per formulation chemical line with formulation item ID, chemical ID, dosage and unit, calculation method, result quantity/unit, validation status/note, and line-level JSON snapshot including the dosage rule and calculation basis.
- Foreign keys preserve process/formulation/run ownership. Chemical and formulation-item references use restrictive foreign keys so referenced master records cannot be deleted and mutate the historical relationship.
- New snapshots are inserted in one database transaction after locking the process row. A failed line insert rolls back the header and every line.
- Run codes are unique and snapshots are append-only through the application: no update/delete route is provided.
- Preview exposes the latest 10 runs and a detail view for each run.
- A snapshot may intentionally record blocked or unverified lines. Snapshot creation is a historical capture, not approval, allocation, issue, or stock movement.
- Summary statuses: `calculated_unverified`, `partially_blocked`, or `blocked`. No status implies stock-unit compatibility or authorization to issue.
- The snapshot stores current process/formulation metadata and lot-level basis values at capture time. Future edits to live production or formulation records do not rewrite the stored JSON.

Migration: `2026-12-24-130000_CreateProcessChemicalRequirementSnapshots.php`.

Remaining before issue:
1. Confirm chemical stock unit metadata and supported unit conversion table/approval semantics.
2. Add explicit unit compatibility validation against the target warehouse/period stock.
3. Add approval/versioning for activating dosage rules; retain who approved and when.
4. Add immutable issue transactions linked to a selected requirement run and process allocation, with period locks and atomic stock/allocated balance updates.


## 14. Chemical issue from process allocation (implemented)

The Process Chemical Allocation page now provides an explicit Issue action for each process-scoped allocation. Issue quantity is entered manually; unverified requirement snapshots never authorize or auto-fill an issue.

- The operator selects an existing allocation row. Process, warehouse, period, chemical and unit are read from the locked database row, not trusted from posted form fields.
- The accounting period must be writable. The allocation must belong to that period and have a non-null process ID.
- The warehouse must be active; the process and parent batch must allow production transactions.
- The transaction locks the allocation and period stock, verifies matching units, and checks the requested quantity against remaining allocation, total allocated warehouse balance, and physical on-hand quantity.
- A successful issue reduces allocation remaining quantity, warehouse on-hand quantity, and warehouse allocated quantity by the same amount.
- One warehouse movement is written as movement type `out`, purpose `production`, with exact process identity and allocation reference.
- One `process_chemical_issues` audit row links the allocation, process, warehouse, period, chemical and source movement. Balance updates, movement and issue record commit together.
- Any validation or database failure rolls back all stock, allocation, movement and issue-record changes.
- Quantities use warehouse precision (three decimal places). No unit conversion is performed.
- Legacy allocations and movements with NULL process identity remain untouched.
- Snapshot statuses `calculated_unverified`, `partially_blocked`, and `blocked` are informational only and do not authorize issue.

Migration: `2026-12-24-140000_CreateProcessChemicalIssues.php`.

Next stage: immutable actual consumption events, physical returns (with inbound stock movements), loss/variance approval, and process-level reconciliation.


## 15. Actual chemical consumption (implemented)

The new `process_chemical_consumption` ledger records actual chemical use separately from warehouse issue.

- Each consumption event references one immutable `process_chemical_issues.id` and repeats its exact process identity.
- The consumption page lists issue transactions in the selected accounting period and shows issued, consumed-to-date, and unconsumed remainder.
- Consumption can be posted only while the source issue's accounting period is open and the exact production process is `in_progress`.
- The transaction locks the period, process and issue, calculates previously posted consumption, and rejects any quantity exceeding the remaining issued quantity.
- Consumption is append-only. Corrections must be represented by future compensating events rather than editing or deleting posted rows.
- Consumption does not create another warehouse movement and does not change warehouse on-hand stock: warehouse stock already decreased when issue was posted.
- Quantities retain the source issue unit and use the warehouse's three-decimal quantity precision. No cross-unit conversion is performed.
- This stage intentionally records consumption only. Return, loss/variance approval, and full reconciliation are separate workflows and are not inferred from the unconsumed remainder.

Migration: `2026-12-24-150000_CreateProcessChemicalConsumptions.php`.


## 16. Physical chemical return and loss approval (implemented)

The return/loss workflow is available at `/warehouse/process-chemical-reconciliation`.

- A physical return is recorded against its exact source issue and process. The receiving warehouse is the original issue warehouse; no alternate warehouse or cross-unit conversion is inferred.
- Return is posted only to the same open accounting period as the source issue. If that period is closed, the operator must follow the accounting-period correction process; this workflow does not silently post into a later period.
- A successful return creates one `in` / `production` warehouse movement and increases physical on-hand quantity. It does not restore process allocation or allocated stock; the returned chemical becomes available stock for a later explicit allocation.
- Loss is a request, not an immediate stock movement. It requires a reason and is separately approved or rejected by an admin. The request and decision are append-only records; decisions cannot be overwritten.
- Pending loss requests reserve part of the unreconciled issue quantity, preventing concurrent return or another loss request from consuming the same balance. Approval rechecks the issue balance while holding its row lock.
- The reconciliation equation is `Issued = Consumed + Returned + Approved Loss + Unreconciled`. Pending loss requests are shown separately and reserved from the available unreconciled amount until decided.
- Loss approval does not create another warehouse movement because the physical stock already left warehouse custody at issue. Rejected loss requests release their reserved amount back to unreconciled.
- Return, loss request, and loss decision records are protected by database immutability triggers. Legacy movements with NULL process identity are unchanged.

Migration: `2026-12-24-160000_CreateProcessChemicalReturnsAndLosses.php`.


## 17. Process Chemical Mass Balance Dashboard

Dashboard `/warehouse/process-chemical-mass-balance` menyajikan rekonsiliasi per periode, Process Batch, chemical, dan satuan. Kebutuhan berasal dari requirement snapshot terbaru per process; alokasi berasal dari saldo allocation; issue/consumption/return/loss berasal dari event ledger. Dashboard tidak menjumlahkan kuantitas lintas satuan atau lintas periode. Requirement yang `calculated_unverified` tetap ditandai belum terverifikasi dan tidak menjadi otorisasi issue. Variance konsumsi terhadap requirement hanya ditampilkan bila unit hasil snapshot sama persis dengan unit ledger; konversi massa-volume atau konversi unit implisit tidak dilakukan.

Perhitungan saldo menggunakan integer milli-unit (tiga desimal): `Unreconciled = Issued - Consumed - Returned - Approved Loss`. Pending loss dicadangkan secara terpisah dan belum mengurangi unreconciled. Status `over_reconciled` dan `invalid_pending_reservation` ditampilkan sebagai anomali.

## 18. Demo data seeder

File `app/Database/Seeds/DemoChemicalMassBalanceSeeder.php` membuat satu dataset sintetis dengan marker `DEMO` pada master, order, batch, formulasi, gudang, dan seluruh catatan. Seeder hanya membuat data; tidak memperbarui master atau transaksi yang sudah ada. Idempotent berdasarkan `DEMO-BATCH-MB-001` dan memerlukan accounting period terbuka yang mencakup hari eksekusi.

Jalankan hanya pada database development/demo:

1. Set `ERP_ENABLE_DEMO_SEED=true` pada `.env`.
2. Jalankan `php spark db:seed DemoChemicalMassBalanceSeeder`.
3. Buka menu Warehouse → Process Chemical Mass Balance dan pilih periode terbuka yang sama.
4. Setelah seeding, hapus/nonaktifkan flag `ERP_ENABLE_DEMO_SEED`.

Data contoh: opening 100 kg, allocation 20 kg, issue 18 kg, consumption 15.5 kg, return 1 kg, approved loss 0.5 kg, pending loss request 0.25 kg. Saldo fisik gudang 83 kg; sisa issue belum direkonsiliasi 1 kg; 0.25 kg direservasi oleh loss request yang menunggu keputusan. Formula demo menggunakan dosis `g/m` dengan registry `needs_review`, sehingga requirement tetap blocked dan tidak menghasilkan angka teoritis yang seolah-olah tervalidasi. Semua chemical, gudang, formulasi, order, dan lot berlabel DEMO ONLY.


## 19. Guard konsumsi setelah return/loss

Actual Chemical Consumption menghitung saldo yang masih boleh dikonsumsi sebagai `Issued - Consumed - Returned - Approved Loss - Pending Loss`. Return, approved loss, dan pending loss tidak dapat dikonsumsi ulang. Pemeriksaan dilakukan kembali dalam transaksi setelah mengunci process dan issue; halaman konsumsi menampilkan komponen tersebut secara terpisah.
