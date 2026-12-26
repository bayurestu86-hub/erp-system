# Production Batch and Process Data Model

## Business rules

- FIFO is not a valid allocation-consumption rule.
- Chemical allocation belongs to a specific production process detail.
- A production batch may contain multiple fabric lots.
- A process detail references one exact finishing formulation version (`finishing_formulation_details.id`).
- One lot may be linked to multiple process details, including dipping and coating.
- One lot may therefore participate in multiple formulation versions without mixing their chemical allocations.
- A process detail may contain multiple lots when they share the same process and formulation version.

## Tables

| Table | Purpose |
|---|---|
| `production_orders` | Stable Production Order identity, customer snapshot, dates and lifecycle |
| `production_order_lots` | Canonical Fabric Lot identity linked to its source Production Order |
| `production_batches` | Batch identity, date, status and notes |
| `production_batch_processes` | A distinct process operation and its exact formulation version |
| `production_batch_lots` | Fabric lots belonging to a batch |
| `production_batch_process_lots` | Many-to-many assignment of lots to process details |
| `chemical_warehouse_period_allocations.production_batch_process_id` | Scope key for chemical allocation |

## Example

Batch `PB-2026-001` contains lot `LOT-A` and lot `LOT-B`.

- Process `DIP-01`: dipping, formulation detail 101 (version 1), linked to LOT-A and LOT-B.
- Process `COAT-01`: coating, formulation detail 102 (version 2), linked to LOT-A only.

Chemical allocations for DIP-01 and COAT-01 are stored against their respective process IDs. Consuming DIP-01 must never consume the COAT-01 allocation, even when the same chemical appears in both formulations.

## Migration and compatibility

Migration `2026-12-18-130000_CreateProductionBatchProcessStructure` creates the normalized batch/process/lot structure and adds a nullable process link to existing chemical allocation rows.

Existing allocation rows remain unlinked (`production_batch_process_id IS NULL`). The migration intentionally does not guess links from free-text references and does not assign old balances by FIFO. Existing rows require explicit reconciliation before they can be consumed through the process-scoped workflow.

## Required application behavior before production rollout

1. Create a batch header and unique process details.
2. Select a precise `finishing_formulation_details.id` for every process detail; do not store only a mutable formulation code.
3. Attach one or more lots to each process detail through `production_batch_process_lots`.
4. Create chemical allocations with the selected process ID.
5. On chemical consumption, lock and consume only allocation rows matching that process ID, warehouse, period and chemical.
6. Validate the aggregate allocated balance against the sum of process-linked allocation balances before committing.
7. Block editing/deleting a batch process once it has posted allocation or consumption movements, unless a controlled reversal workflow is used.

The schema is the foundation only. The batch/process UI, allocation form integration, posting service and domain regression tests must be completed before enabling this workflow in production.


## Cross-Production-Order batch decision

A single Process Batch MAY contain fabric lots originating from multiple Production Orders, provided each assigned process requirement is compatible. Compatibility is evaluated per process assignment, not by Production Order identity.

Required invariants:

- Every fabric lot retains an immutable reference to its source Production Order and canonical order-lot record.
- A Process Batch may group multiple source order-lots; the source Production Order must never be inferred from a batch code or free-text lot code.
- Each process detail selects one exact formulation detail/version. Lots assigned to that process detail must satisfy the configured process and formulation compatibility rules.
- The same canonical fabric lot may be assigned to more than one process detail (for example Dipping and Coating), and may have separate quantity assignments for different formulation versions where the production requirement allows it.
- The assigned quantity for a source lot/process/formulation must not exceed the lot quantity remaining for that same assignment dimension. The application must define whether quantities are tracked in meters, kilograms, or both and must not add unlike units.

## Source-lot relationship — prerequisite

The current repository does not yet define Production Order or canonical Fabric Lot tables. Therefore, `production_batch_lots.lot_code` is currently only a text snapshot and is insufficient for end-to-end traceability.

Before enabling production transactions, introduce or map the canonical source entities:

- `production_orders`: stable Production Order identity and lifecycle.
- `production_order_lots` (or the existing canonical lot table if one is added by a future module): stable Fabric Lot identity, source order FK, fabric identity, original quantity and unit.
- `production_batch_lots`: batch membership/snapshot linked by FK to the canonical source lot; do not make this the only record of the lot's origin.

Do not create duplicate source tables if an equivalent canonical order/lot model is introduced elsewhere. Confirm naming, ownership, existing legacy data, and primary-key types before writing the migration.

## Same-batch referential integrity

The current `production_batch_process_lots` table has independent foreign keys to a process and a batch lot. Those foreign keys do not ensure that both parent rows belong to the same `production_batches.id`.

A follow-up migration should enforce this invariant at database level, preferably by adding unique composite keys `(id, batch_id)` to both parent tables, adding `batch_id` to the junction table, and adding composite foreign keys from `(production_batch_process_id, batch_id)` and `(production_batch_lot_id, batch_id)` to their respective parents. The service layer must still validate this before insert and return a clear validation error.

## Chemical allocation uniqueness compatibility

The original allocation migration creates unique key `(warehouse_id, period_id, chemical_id, formulation_reference)`. The Process Batch migration adds a second unique key `(warehouse_id, period_id, chemical_id, production_batch_process_id)`, but does not remove the older key.

That older key can prevent separate process-scoped rows when the same formulation reference is reused. The follow-up migration must inspect the deployed index name and existing data, then remove the old uniqueness rule (retaining a non-unique lookup index if needed) so the process ID becomes the allocation identity. Keep legacy rows with NULL process IDs unchanged and require explicit reconciliation; do not auto-assign them.

## Implementation gate

The current repository has no Production Order or canonical Fabric Lot schema, and the Process Batch module is still a schema foundation. Do not enable the new workflow or run this migration against production until source-lot ownership, composite same-batch constraints, allocation index migration, transaction services, and regression tests are implemented and reviewed.


## Initial implementation status

The Production module now has an initial operational slice:

- Production Order screen creates an order and one or more canonical Fabric Lots in one database transaction.
- Process Batch screen selects one or more open Fabric Lots, including lots from different Production Orders.
- Each Process Detail selects one active `finishing_formulation_details.id`; the process name is taken from the formulation header, not typed as an unrelated free-text value.
- A Fabric Lot is stored once in the batch and linked to each selected Process Detail through `production_batch_process_lots`.
- The batch-lot source reference is nullable for legacy rows; new Process Batch records set it to the canonical `production_order_lots.id`.
- Database composite foreign keys enforce that a process assignment and its batch lot belong to the same batch.
- Batch membership uniqueness uses canonical source-lot ID, not lot-code text, because identical lot codes may exist under different Production Orders.

Routes:
- `/production/orders`
- `/production/process-batches`

## Current implementation limits — do not treat as production-ready

- No process compatibility master exists yet. The user must select the appropriate formulation version; the system currently validates that the selected version exists and is Active, but cannot independently prove fabric/process compatibility.
- Partial lot splits and per-assignment quantity overrides are not implemented. The current assignment copies the source lot's planned meters and kilograms to each selected process.
- No batch edit, release, start, complete, cancel, or controlled reversal workflow yet.
- Migration `2026-12-24-100000_ScopeChemicalAllocationsToProductionProcess` removes the old formulation-reference uniqueness rule and preserves a non-unique legacy lookup index. Existing NULL process links are unchanged.
- The new Warehouse page `/warehouse/process-chemical-allocations` creates and releases allocations against an exact `production_batch_process_id`.
- Each process allocation updates the warehouse period stock's `allocated_quantity`, the matching allocation balance, and the chemical movement ledger in one database transaction.
- Process allocation balances and their process IDs are carried into the next accounting period when period balances are initialized; opening allocation movement rows retain the same process identity.
- Chemical movement rows now also store `production_batch_process_id`. The legacy movement edit/delete endpoints refuse to modify these rows; changes must go through the Process Allocation screen.
- Legacy generic Warehouse allocation remains available for historical/non-process references. It is not used by the new Process Batch workflow.
- Existing free-text batch lots and legacy chemical allocations remain unmapped. No automatic historical reconciliation is performed.
- Before production rollout, implement allocation index compatibility, process-scoped warehouse services, material usage/reversal ledger, concurrency tests, and end-to-end regression tests.


## Process-scoped Chemical Allocation slice

Route: `/warehouse/process-chemical-allocations`

- Lists eligible Process Details from draft/planned/in-progress batches and the selected open accounting period.
- Operator selects an active chemical warehouse, a tracked chemical with a period balance, quantity (up to 3 decimal places), and Allocate or Release.
- Allocation checks current Available quantity while locking the warehouse stock row; release checks both process allocation balance and warehouse allocated balance.
- The write is atomic across `chemical_warehouse_period_stocks`, `chemical_warehouse_period_allocations`, and `chemical_stock_movements`.
- The process ID is persisted in both allocation and movement ledger records.
- Legacy allocation rows with NULL process IDs remain unchanged and are not included in the process allocation view.
- Generic legacy movement edit/delete is blocked for movements with a Process ID to prevent bypassing the process-scoped balance logic.

## Remaining before operational release

- Formulation-driven planned chemical requirement calculation is not yet implemented. Current allocation entry is manual; it does not calculate kg/L needs from recipe dosage and process lot quantities.
- Actual chemical issue/consumption, return-to-stock, partial use, wastage/loss, and reconciliation against planned dosage are not yet implemented.
- No operator/shift handover or approval workflow yet.
- No end-to-end MySQL transaction tests have been run against a deployed schema. CI currently covers PHP syntax and the repository's starter PHPUnit suite only.
