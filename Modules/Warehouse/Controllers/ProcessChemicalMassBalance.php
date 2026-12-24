<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AccountingPeriodContext;
use Modules\Warehouse\Libraries\ProcessChemicalMassBalanceCalculator;

class ProcessChemicalMassBalance extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $context = (new AccountingPeriodContext())->get();
        $period = $context['mode'] === 'period' ? $context['selected'] : null;
        $rows = [];
        $processes = [];
        $pendingLossCount = 0;

        // A mass balance is period-specific. "All periods" is intentionally not
        // aggregated because the same process/chemical may have different stock units
        // or opening balances across periods.
        if ($period !== null) {
            $calculator = new ProcessChemicalMassBalanceCalculator();
            $periodId = (int) $period['id'];
            $processes = $db->query(
                "SELECT p.id AS process_id, p.process_code, p.process_type, p.status AS process_status,
                        p.formulation_detail_id, b.batch_code, b.batch_date, b.status AS batch_status,
                        d.part_no, d.version, h.group_name,
                        (SELECT GROUP_CONCAT(DISTINCT po.order_no ORDER BY po.order_no SEPARATOR ', ')
                         FROM production_batch_process_lots pl
                         JOIN production_batch_lots bl ON bl.id=pl.production_batch_lot_id
                         JOIN production_order_lots pol ON pol.id=bl.source_lot_id
                         JOIN production_orders po ON po.id=pol.production_order_id
                         WHERE pl.production_batch_process_id=p.id) AS production_orders,
                        (SELECT GROUP_CONCAT(DISTINCT pol.lot_code ORDER BY pol.lot_code SEPARATOR ', ')
                         FROM production_batch_process_lots pl
                         JOIN production_batch_lots bl ON bl.id=pl.production_batch_lot_id
                         JOIN production_order_lots pol ON pol.id=bl.source_lot_id
                         WHERE pl.production_batch_process_id=p.id) AS fabric_lots
                 FROM production_batch_processes p
                 JOIN production_batches b ON b.id=p.batch_id
                 JOIN finishing_formulation_details d ON d.id=p.formulation_detail_id
                 JOIN finishing_formulation_headers h ON h.id=d.header_id
                 WHERE EXISTS (
                    SELECT 1 FROM chemical_warehouse_period_allocations a
                    WHERE a.production_batch_process_id=p.id AND a.period_id=?
                 ) OR EXISTS (
                    SELECT 1 FROM process_chemical_issues i
                    WHERE i.production_batch_process_id=p.id AND i.period_id=?
                 ) OR EXISTS (
                    SELECT 1 FROM process_chemical_requirement_runs r
                    WHERE r.production_batch_process_id=p.id
                      AND r.created_at >= ? AND r.created_at < DATE_ADD(?, INTERVAL 1 DAY)
                 )
                 ORDER BY b.batch_date DESC,b.batch_code,p.process_code",
                [$periodId, $periodId, $period['start_date'], $period['end_date']]
            )->getResultArray();

            $processMap = [];
            foreach ($processes as $process) {
                $processMap[(int) $process['process_id']] = $process;
            }

            $rowsByKey = [];
            $ensureRow = static function (int $processId, int $chemicalId, string $unit, array $chemical, ?int $periodId = null) use (&$rowsByKey, $processMap): string {
                $key = $processId . '|' . $chemicalId . '|' . strtoupper(trim($unit)) . '|' . ($periodId ?? 0);
                if (! isset($rowsByKey[$key])) {
                    $process = $processMap[$processId] ?? [];
                    $rowsByKey[$key] = [
                        'process_id' => $processId,
                        'batch_code' => $process['batch_code'] ?? '-',
                        'process_code' => $process['process_code'] ?? '-',
                        'process_type' => $process['process_type'] ?? '-',
                        'production_orders' => $process['production_orders'] ?? '-',
                        'fabric_lots' => $process['fabric_lots'] ?? '-',
                        'formulation' => trim(($process['part_no'] ?? '-') . ' V' . ($process['version'] ?? '-')),
                        'chemical_id' => $chemicalId,
                        'part_no' => $chemical['part_no'] ?? '-',
                        'trade_name' => $chemical['trade_name'] ?? 'Chemical',
                        'unit' => $unit,
                        'period_id' => $periodId,
                        'requirement_quantity' => null,
                        'requirement_status' => 'not_available',
                        'requirement_basis' => null,
                        'requirement_run' => null,
                        'allocation_remaining' => 0.0,
                        'issued_quantity' => 0.0,
                        'consumed_quantity' => 0.0,
                        'returned_quantity' => 0.0,
                        'approved_loss' => 0.0,
                        'pending_loss' => 0.0,
                        'unreconciled_quantity' => 0.0,
                        'ledger_unit' => null,
                        'issue_count' => 0,
                    ];
                }
                return $key;
            };

            // Latest immutable requirement run per process. Calculated values remain
            // labelled unverified until the result unit is checked against stock unit.
            $requirements = $db->query(
                "SELECT r.id AS run_id,r.production_batch_process_id,r.formulation_detail_id,
                        fd.part_no AS snapshot_part_no,fd.version AS snapshot_version,
                        r.run_code,r.basis_mode,r.calculation_status,
                        l.chemical_id,l.dosage_unit,l.result_quantity,l.result_unit,l.line_status,
                        c.part_no,c.trade_name
                 FROM process_chemical_requirement_runs r
                 JOIN (SELECT production_batch_process_id,MAX(id) AS latest_id
                       FROM process_chemical_requirement_runs
                       WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY)
                       GROUP BY production_batch_process_id) latest
                   ON latest.latest_id=r.id
                 JOIN process_chemical_requirement_run_lines l ON l.run_id=r.id
                 JOIN finishing_formulation_details fd ON fd.id=r.formulation_detail_id
                 LEFT JOIN chemicals c ON c.id=l.chemical_id
                 WHERE l.chemical_id IS NOT NULL
                 ORDER BY r.id,l.id",
                [$period['start_date'], $period['end_date']]
            )->getResultArray();

            foreach ($requirements as $line) {
                $unit = trim((string) ($line['result_unit'] ?: $line['dosage_unit']));
                if ($unit === '') {
                    $unit = 'unit-not-set';
                }
                $processId = (int) $line['production_batch_process_id'];
                if (! isset($processMap[$processId])) {
                    continue;
                }
                $key = $ensureRow($processId, (int) $line['chemical_id'], $unit, $line, $periodId);
                $rowsByKey[$key]['requirement_run'] = $line['run_code'];
                $rowsByKey[$key]['requirement_formulation'] = $line['snapshot_part_no'] . ' V' . $line['snapshot_version'];
                $rowsByKey[$key]['requirement_basis'] = $line['basis_mode'];
                $rowsByKey[$key]['requirement_status'] = $line['line_status'];
                if (is_numeric($line['result_quantity']) && in_array($line['line_status'], ['calculated_unverified', 'ready'], true)) {
                    $rowsByKey[$key]['requirement_quantity'] = ($rowsByKey[$key]['requirement_quantity'] ?? 0.0) + (float) $line['result_quantity'];
                }
            }

            $allocations = $db->query(
                "SELECT a.production_batch_process_id,a.chemical_id,a.unit,SUM(a.quantity) AS remaining_quantity,
                        c.part_no,c.trade_name
                 FROM chemical_warehouse_period_allocations a
                 JOIN chemicals c ON c.id=a.chemical_id
                 WHERE a.period_id=? AND a.production_batch_process_id IS NOT NULL
                 GROUP BY a.production_batch_process_id,a.chemical_id,a.unit,c.part_no,c.trade_name",
                [$periodId]
            )->getResultArray();
            foreach ($allocations as $allocation) {
                $processId = (int) $allocation['production_batch_process_id'];
                if (! isset($processMap[$processId])) continue;
                $key = $ensureRow($processId, (int) $allocation['chemical_id'], (string) $allocation['unit'], $allocation, $periodId);
                $rowsByKey[$key]['allocation_remaining'] += (float) $allocation['remaining_quantity'];
                $rowsByKey[$key]['ledger_unit'] = (string) $allocation['unit'];
            }

            $issues = $db->query(
                "SELECT i.id AS issue_id,i.production_batch_process_id,i.chemical_id,i.issued_quantity,i.unit,
                        c.part_no,c.trade_name,
                        COALESCE(u.total,0) AS consumed_quantity,
                        COALESCE(rt.total,0) AS returned_quantity,
                        COALESCE(ls.approved,0) AS approved_loss,
                        COALESCE(ls.pending,0) AS pending_loss
                 FROM process_chemical_issues i
                 JOIN chemicals c ON c.id=i.chemical_id
                 LEFT JOIN (SELECT issue_id,SUM(consumed_quantity) total FROM process_chemical_consumptions GROUP BY issue_id) u ON u.issue_id=i.id
                 LEFT JOIN (SELECT issue_id,SUM(returned_quantity) total FROM process_chemical_returns GROUP BY issue_id) rt ON rt.issue_id=i.id
                 LEFT JOIN (
                    SELECT q.issue_id,
                           SUM(CASE WHEN d.decision='approved' THEN q.requested_quantity ELSE 0 END) approved,
                           SUM(CASE WHEN d.id IS NULL THEN q.requested_quantity ELSE 0 END) pending
                    FROM process_chemical_loss_requests q
                    LEFT JOIN process_chemical_loss_decisions d ON d.loss_request_id=q.id
                    GROUP BY q.issue_id
                 ) ls ON ls.issue_id=i.id
                 WHERE i.period_id=?
                 ORDER BY i.production_batch_process_id,c.part_no,i.id",
                [$periodId]
            )->getResultArray();

            foreach ($issues as $issue) {
                $processId = (int) $issue['production_batch_process_id'];
                if (! isset($processMap[$processId])) continue;
                $key = $ensureRow($processId, (int) $issue['chemical_id'], (string) $issue['unit'], $issue, $periodId);
                $rowsByKey[$key]['issued_quantity'] += (float) $issue['issued_quantity'];
                $rowsByKey[$key]['consumed_quantity'] += (float) $issue['consumed_quantity'];
                $rowsByKey[$key]['returned_quantity'] += (float) $issue['returned_quantity'];
                $rowsByKey[$key]['approved_loss'] += (float) $issue['approved_loss'];
                $rowsByKey[$key]['pending_loss'] += (float) $issue['pending_loss'];
                $rowsByKey[$key]['issue_count']++;
                $rowsByKey[$key]['ledger_unit'] = (string) $issue['unit'];
            }

            foreach ($rowsByKey as &$row) {
                $balance = $calculator->calculate(
                    $row['issued_quantity'],
                    $row['consumed_quantity'],
                    $row['returned_quantity'],
                    $row['approved_loss'],
                    $row['pending_loss']
                );
                $row['unreconciled_quantity'] = $balance['unreconciled'];
                $row['unreserved_unreconciled'] = $balance['unreserved_unreconciled'];
                $row['balance_status'] = $balance['status'];
                $row['unit_match'] = $row['requirement_quantity'] !== null
                    && $row['ledger_unit'] !== null
                    && strtoupper(trim((string) $row['unit'])) === strtoupper(trim((string) $row['ledger_unit']));
                $row['requirement_variance'] = $row['unit_match'] && $row['issue_count'] > 0
                    ? $row['consumed_quantity'] - (float) $row['requirement_quantity']
                    : null;
                $row['over_issued'] = $balance['status'] === 'over_reconciled';
                if ($row['pending_loss'] > 0) $pendingLossCount++;
            }
            unset($row);
            $rows = array_values($rowsByKey);
            usort($rows, static fn(array $a, array $b): int => [$a['batch_code'], $a['process_code'], $a['part_no'], $a['unit']] <=> [$b['batch_code'], $b['process_code'], $b['part_no'], $b['unit']]);
        }

        $counts = [
            'processes' => count($processes),
            'chemical_lines' => count($rows),
            'unreconciled_lines' => count(array_filter($rows, static fn(array $r): bool => $r['unreconciled_quantity'] > 0.0005)),
            'over_reconciled_lines' => count(array_filter($rows, static fn(array $r): bool => $r['balance_status'] === 'over_reconciled')),
            'invalid_pending_lines' => count(array_filter($rows, static fn(array $r): bool => $r['balance_status'] === 'invalid_pending_reservation')),
            'pending_loss_lines' => $pendingLossCount,
        ];

        return $this->render('Modules\\Warehouse\\Views\\process_chemical_mass_balance', [
            'title' => 'Process Chemical Mass Balance',
            'periodContext' => $context,
            'period' => $period,
            'rows' => $rows,
            'counts' => $counts,
        ]);
    }
}
