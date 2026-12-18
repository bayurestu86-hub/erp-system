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
