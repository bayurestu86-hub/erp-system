# Production Process Batch — UX & Workflow Specification

## Purpose

Provide one operational workspace for planning a production process batch, grouping fabric lots, assigning formulation versions, allocating materials, and recording actual usage. The workspace is designed for PPIC, production, and chemical warehouse operators.

This document defines the first functional scope. It does not introduce FIFO allocation.

## Core domain rules

1. Material allocation is driven by Production Order and Process Batch, not FIFO.
2. A Process Batch may contain multiple fabric types when they share the same formulation/process requirement.
3. A fabric lot may be split across more than one formulation version.
4. A fabric lot may have multiple concurrent process requirements, for example Dipping and Coating. Each process requirement is tracked independently.
5. Every allocation and actual-usage record must retain its source Production Order (through the canonical fabric-lot record), Process Batch, fabric lot, process, exact formulation identity/version, warehouse, unit, and transaction history. A batch may include multiple Production Orders; order origin must remain visible and queryable per lot.
6. Never combine different formulation versions into one material requirement line merely because the recipe name is the same.
7. Stock availability must distinguish on-hand, already allocated, and available-to-allocate quantities. Prevent over-allocation and negative available balances transactionally.
8. Preserve audit history. Corrections should use controlled reversal/adjustment transactions rather than silently overwriting posted usage.

## Navigation and primary screens

### 1. Production Control

Landing page with clear entry points: Process Batch, Chemical Allocation, Material Usage, and Batch Monitoring. Show operational counts only when backed by real queries. Until then, show an explicit empty/not-yet-configured state; do not render fabricated KPI values.

### 2. Process Batch list

Recommended columns: batch number; planned date and shift; process type; Production Order references; fabric lot count; formulation version count; planned fabric quantity with explicit unit; batch status; responsible operator.

Filters: date range, process type, status, Production Order, and machine/work center when master data is available. Primary action: Create Process Batch.

### 3. Create / edit Process Batch

Use a guided multi-section form.

**Batch header:** batch date and shift; process type (Dyeing, Dipping, Coating, or configured process); machine/work center; supervisor/responsible operator; notes.

**Production Order and fabric lots:** search and select one or more Production Orders, then select their canonical fabric lots. A single Process Batch MAY combine lots from multiple Production Orders when the process requirement and exact formulation version are compatible. Show the source Production Order number on every lot row alongside fabric code/type, lot number, planned quantity, unit, and remaining unassigned quantity. Preserve the canonical source-order-lot reference; never rely on a free-text lot code as the only traceability key. Prevent assigning more than the remaining assignable quantity for that lot and assignment dimension.

**Formulation assignment:** select formulation and immutable version/detail version; show effective recipe and status for review; allow a lot to have multiple formulation assignments by quantity; keep each process requirement separate so a Dipping assignment cannot overwrite a Coating assignment for the same lot. Show reconciliation: lot planned quantity = sum of assigned quantities + unassigned quantity.

### 4. Chemical / formulation allocation

Allocation is created from a Process Batch and its formulation-version requirements.

Show batch, order, lot, process, formulation version, required material quantity and unit, warehouse and stock unit, on-hand/allocated/available balances, requested/approved/issued/returned/net-used quantities, allocation status, and transaction history.

Actions: draft request, review/approve, issue to production, partial issue, return unused material, and cancel or reverse using an auditable transaction.

Do not calculate allocation by FIFO. Select the source warehouse/material explicitly according to the production requirement and authorized user decision.

### 5. Actual material usage

Capture issued quantity, actual used quantity, returned quantity, loss/variance quantity, unit and conversion basis, weighing timestamp and operator, and optional scale/reference identifier.

Reconciliation: net issued = issued quantity - returned quantity; variance = actual used quantity - planned requirement. Keep calculation precision and display precision explicit. Require a reason for material variance beyond the configured tolerance.

### 6. Batch monitoring

Provide timeline/status view: Draft, Planned, Waiting for allocation, Partially allocated, Ready, In process, Completed, Closed/reconciled, and Cancelled. Statuses must be derived from persisted workflow events, not manually inferred by the browser.

## Interaction and visual conventions

- Keep the existing Falcon + Bootstrap 5 visual system and shared erp-ui.css tokens.
- Use a clear page header, one primary action, compact filter row, readable data table, and contextual detail panels.
- Use progressive disclosure: batch header first, then lot assignments, formulation versions, and allocation details.
- Keep unit labels visible beside every quantity; never show a bare numeric amount.
- Use inline validation next to the affected row and a summary of blocking issues before submission.
- Use confirmation dialogs for issue, return, completion, cancellation, and reversal.
- On mobile, convert wide tables to horizontally scrollable tables or stacked record summaries without hiding identifiers.
- Provide empty, loading, validation-error, permission-denied, and success states.
- Do not expose actions that have no implemented server endpoint.

## First implementation boundary

The first functional increment should deliver: Process Batch master/list and detail; batch-to-Production-Order and fabric-lot assignments; multiple formulation-version assignments per lot; separate concurrent process requirements for the same lot; and batch audit trail/status transitions.

Chemical allocation and actual usage should be implemented after the batch identity and assignment model is stable, so all later transactions can reference the same immutable batch/lot/process/formulation context.

## Data integrity and test scenarios

At minimum, cover: one batch containing two fabric types sharing one formulation version; one fabric lot split across two formulation versions; one fabric lot with concurrent Dipping and Coating process requirements; partial lot assignment with a remaining unassigned quantity; assignment beyond remaining lot quantity; allocation beyond available stock; partial issue and partial return; actual usage differing from planned quantity; concurrent allocation attempts against the same stock balance; and reversal of a posted transaction while preserving its original audit record.