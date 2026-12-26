<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

/**
 * Creates one isolated, clearly labelled demo production/chemical ledger.
 *
 * Run only on a development database after setting ERP_ENABLE_DEMO_SEED=true:
 * php spark db:seed DemoChemicalMassBalanceSeeder
 *
 * The seed is idempotent and never updates existing master or transaction rows.
 */
class DemoChemicalMassBalanceSeeder extends Seeder
{
    private const ORDER_NO = 'DEMO-PO-MB-001';
    private const BATCH_CODE = 'DEMO-BATCH-MB-001';
    private const CHEMICAL_PART_NO = 'DEMO-CHEM-MB-001';
    private const WAREHOUSE_CODE = 'DEMO-WH-MB';

    public function run()
    {
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
            throw new RuntimeException('Demo seeder tidak boleh dijalankan pada environment production.');
        }

        if (! filter_var(env('ERP_ENABLE_DEMO_SEED', 'false'), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException(
                'Demo seeder dinonaktifkan. Set ERP_ENABLE_DEMO_SEED=true hanya pada database development/demo sebelum menjalankannya.'
            );
        }

        $db = $this->db;
        if (! $db->tableExists('process_chemical_issues')
            || ! $db->tableExists('process_chemical_returns')
            || ! $db->tableExists('process_chemical_requirement_runs')) {
            throw new RuntimeException('Jalankan seluruh migration ERP terlebih dahulu sebelum membuat demo data.');
        }

        $existing = $db->table('production_batches')->where('batch_code', self::BATCH_CODE)->get()->getRowArray();
        if ($existing !== null) {
            // Never refresh or overwrite a demo ledger after users have explored it.
            return;
        }

        $today = date('Y-m-d');
        $period = $db->table('accounting_periods')
            ->where('status', 'open')
            ->where('start_date <=', $today)
            ->where('end_date >=', $today)
            ->orderBy('start_date', 'DESC')
            ->get()->getRowArray();
        if ($period === null) {
            throw new RuntimeException('Demo data membutuhkan satu accounting period berstatus open yang mencakup tanggal hari ini.');
        }

        foreach ([
            ['chemicals', 'part_no'],
            ['chemical_warehouses', 'code'],
            ['production_orders', 'order_no'],
        ] as [$table, $column]) {
            $value = match ($table) {
                'chemicals' => self::CHEMICAL_PART_NO,
                'chemical_warehouses' => self::WAREHOUSE_CODE,
                default => self::ORDER_NO,
            };
            if ($db->table($table)->where($column, $value)->countAllResults() > 0) {
                throw new RuntimeException('Demo master marker sudah ada tanpa demo batch lengkap. Periksa data DEMO secara manual; seeder tidak akan menimpa.');
            }
        }

        $now = date('Y-m-d H:i:s');
        $periodId = (int) $period['id'];
        $db->transBegin();

        try {
            // Synthetic chemical and warehouse: no real chemical identity is implied.
            $db->table('chemicals')->insert([
                'part_no' => self::CHEMICAL_PART_NO,
                'trade_name' => 'DEMO ONLY - Synthetic Finishing Chemical',
                'usage_tags' => 'DEMO ONLY; NOT FOR PRODUCTION',
                'supplier' => 'DEMO DATA',
                'is_tracked' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $chemicalId = (int) $db->insertID();

            $db->table('chemical_warehouses')->insert([
                'code' => self::WAREHOUSE_CODE,
                'name' => 'DEMO ONLY - Chemical Warehouse',
                'location' => 'DEMO DATA - Do not use for real stock',
                'description' => 'Synthetic test warehouse created by DemoChemicalMassBalanceSeeder.',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $warehouseId = (int) $db->insertID();

            $db->table('chemical_warehouse_periods')->insert([
                'warehouse_id' => $warehouseId,
                'period_id' => $periodId,
                'source_period_id' => null,
                'created_by' => null,
                'created_at' => $now,
            ]);

            // A synthetic recipe is deliberately marked as a review-required dosage.
            // It demonstrates that the system blocks unverified g/m calculation.
            $db->table('finishing_formulation_headers')->insert([
                'group_name' => 'DEMO ONLY',
                'process_name' => 'Dipping Demo',
                'segment' => 'DEMO',
                'note' => 'Synthetic formulation. Not a production recipe.',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $headerId = (int) $db->insertID();

            $db->table('finishing_formulation_details')->insert([
                'header_id' => $headerId,
                'part_no' => 'DEMO-FORMULA-MB-001',
                'version' => 1,
                'status' => 'active',
                'document_path' => null,
                'tag' => 'DEMO ONLY',
                'last_used' => null,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $detailId = (int) $db->insertID();

            $db->table('finishing_formulation_items')->insert([
                'detail_version_id' => $detailId,
                'chemical_id' => $chemicalId,
                'dosage' => 100,
                'dosage_unit' => 'g/m',
                'sequence' => 1,
            ]);
            $formulationItemId = (int) $db->insertID();

            $db->table('production_orders')->insert([
                'order_no' => self::ORDER_NO,
                'order_date' => $today,
                'due_date' => $today,
                'customer_code' => 'DEMO-CUSTOMER',
                'customer_name' => 'DEMO ONLY - Sample Customer',
                'status' => 'in_progress',
                'notes' => 'Synthetic demo order. No customer commitment.',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $orderId = (int) $db->insertID();

            $db->table('production_order_lots')->insert([
                'production_order_id' => $orderId,
                'lot_code' => 'DEMO-LOT-MB-001',
                'fabric_code' => 'DEMO-FABRIC',
                'fabric_description' => 'Synthetic polyester fabric sample',
                'planned_length_m' => 1000,
                'planned_weight_kg' => 125,
                'length_unit' => 'm',
                'weight_unit' => 'kg',
                'status' => 'open',
                'notes' => 'DEMO ONLY',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $orderLotId = (int) $db->insertID();

            $db->table('production_batches')->insert([
                'batch_code' => self::BATCH_CODE,
                'batch_date' => $today,
                'status' => 'in_progress',
                'notes' => 'DEMO ONLY - process chemical mass balance sample.',
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $batchId = (int) $db->insertID();

            $db->table('production_batch_processes')->insert([
                'batch_id' => $batchId,
                'process_code' => 'DIPPING-DEMO',
                'process_type' => 'Dipping',
                'formulation_detail_id' => $detailId,
                'status' => 'in_progress',
                'planned_start_at' => $now,
                'planned_end_at' => $now,
                'started_at' => $now,
                'completed_at' => null,
                'notes' => 'DEMO ONLY',
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $processId = (int) $db->insertID();

            $db->table('production_batch_lots')->insert([
                'batch_id' => $batchId,
                'lot_code' => 'DEMO-LOT-MB-001',
                'fabric_code' => 'DEMO-FABRIC',
                'fabric_description' => 'Synthetic polyester fabric sample',
                'planned_length_m' => 1000,
                'planned_weight_kg' => 125,
                'source_lot_id' => $orderLotId,
                'notes' => 'DEMO ONLY',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $batchLotId = (int) $db->insertID();

            $db->table('production_batch_process_lots')->insert([
                'production_batch_process_id' => $processId,
                'production_batch_lot_id' => $batchLotId,
                'batch_id' => $batchId,
                'planned_length_m' => 1000,
                'planned_weight_kg' => 125,
                'actual_length_m' => 950,
                'actual_weight_kg' => 118.75,
                'status' => 'in_progress',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Opening stock 100 kg -> allocate 20 -> issue 18 -> return 1 = 83 kg.
            $db->table('chemical_warehouse_stocks')->insert([
                'warehouse_id' => $warehouseId,
                'chemical_id' => $chemicalId,
                'quantity' => 83,
                'unit' => 'kg',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $db->table('chemical_warehouse_period_stocks')->insert([
                'warehouse_id' => $warehouseId,
                'period_id' => $periodId,
                'chemical_id' => $chemicalId,
                'opening_quantity' => 100,
                'quantity' => 83,
                'allocated_quantity' => 2,
                'opening_allocated_quantity' => 0,
                'opening_available_quantity' => 100,
                'unit' => 'kg',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->insertMovement($warehouseId, $periodId, $chemicalId, $processId, 'opening', 100, 'Opening DEMO stock', 'DEMO-OPENING', $now);
            $this->insertMovement($warehouseId, $periodId, $chemicalId, $processId, 'allocate', 20, 'Allocate DEMO process', self::BATCH_CODE . '/DIPPING-DEMO', $now);

            $db->table('chemical_warehouse_period_allocations')->insert([
                'warehouse_id' => $warehouseId,
                'period_id' => $periodId,
                'chemical_id' => $chemicalId,
                'formulation_reference' => 'PROCESS:' . $processId,
                'opening_quantity' => 0,
                'quantity' => 2,
                'unit' => 'kg',
                'production_batch_process_id' => $processId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $allocationId = (int) $db->insertID();

            $db->table('chemical_stock_movements')->insert([
                'warehouse_id' => $warehouseId,
                'period_id' => $periodId,
                'chemical_id' => $chemicalId,
                'production_batch_process_id' => $processId,
                'movement_type' => 'out',
                'movement_purpose' => 'production',
                'quantity' => 18,
                'unit' => 'kg',
                'reference' => self::BATCH_CODE . '/DIPPING-DEMO/ALLOC-' . $allocationId,
                'note' => 'DEMO ONLY - issue chemical',
                'created_by' => null,
                'created_at' => $now,
            ]);
            $issueMovementId = (int) $db->insertID();

            $db->table('process_chemical_issues')->insert([
                'production_batch_process_id' => $processId,
                'allocation_id' => $allocationId,
                'warehouse_id' => $warehouseId,
                'period_id' => $periodId,
                'chemical_id' => $chemicalId,
                'movement_id' => $issueMovementId,
                'issued_quantity' => 18,
                'unit' => 'kg',
                'note' => 'DEMO ONLY - sample issue',
                'issued_by' => null,
                'issued_at' => $now,
            ]);
            $issueId = (int) $db->insertID();

            $db->table('process_chemical_consumptions')->insert([
                'issue_id' => $issueId,
                'production_batch_process_id' => $processId,
                'consumed_quantity' => 15.5,
                'unit' => 'kg',
                'note' => 'DEMO ONLY - sample actual consumption',
                'recorded_by' => null,
                'consumed_at' => $now,
            ]);

            $db->table('chemical_stock_movements')->insert([
                'warehouse_id' => $warehouseId,
                'period_id' => $periodId,
                'chemical_id' => $chemicalId,
                'production_batch_process_id' => $processId,
                'movement_type' => 'in',
                'movement_purpose' => 'production',
                'quantity' => 1,
                'unit' => 'kg',
                'reference' => 'RETURN-ISSUE-' . $issueId,
                'note' => 'DEMO ONLY - sample physical return',
                'created_by' => null,
                'created_at' => $now,
            ]);
            $returnMovementId = (int) $db->insertID();
            $db->table('process_chemical_returns')->insert([
                'issue_id' => $issueId,
                'production_batch_process_id' => $processId,
                'movement_id' => $returnMovementId,
                'returned_quantity' => 1,
                'unit' => 'kg',
                'note' => 'DEMO ONLY - sample return',
                'recorded_by' => null,
                'returned_at' => $now,
            ]);

            $db->table('process_chemical_loss_requests')->insert([
                'issue_id' => $issueId,
                'production_batch_process_id' => $processId,
                'requested_quantity' => 0.5,
                'unit' => 'kg',
                'reason' => 'DEMO ONLY - sample approved loss',
                'requested_by' => null,
                'requested_at' => $now,
            ]);
            $approvedLossId = (int) $db->insertID();
            $db->table('process_chemical_loss_decisions')->insert([
                'loss_request_id' => $approvedLossId,
                'decision' => 'approved',
                'decision_note' => 'DEMO ONLY - sample approval',
                'decided_by' => null,
                'decided_at' => $now,
            ]);

            $db->table('process_chemical_loss_requests')->insert([
                'issue_id' => $issueId,
                'production_batch_process_id' => $processId,
                'requested_quantity' => 0.25,
                'unit' => 'kg',
                'reason' => 'DEMO ONLY - sample pending loss approval',
                'requested_by' => null,
                'requested_at' => $now,
            ]);

            $db->table('process_chemical_requirement_runs')->insert([
                'run_code' => 'DEMO-MB-REQ-001',
                'production_batch_process_id' => $processId,
                'formulation_detail_id' => $detailId,
                'basis_mode' => 'actual',
                'calculation_status' => 'blocked',
                'line_count' => 1,
                'calculated_line_count' => 0,
                'blocked_line_count' => 1,
                'basis_snapshot_json' => json_encode([
                    'basis_mode' => 'actual',
                    'total_actual_length_m' => 950,
                    'total_actual_weight_kg' => 118.75,
                    'note' => 'DEMO ONLY. Dosage registry remains needs_review; no theoretical quantity is authorized.',
                ], JSON_THROW_ON_ERROR),
                'process_snapshot_json' => json_encode([
                    'batch_code' => self::BATCH_CODE,
                    'process_code' => 'DIPPING-DEMO',
                    'formulation_detail_id' => $detailId,
                    'demo' => true,
                ], JSON_THROW_ON_ERROR),
                'created_by' => null,
                'created_at' => $now,
            ]);
            $runId = (int) $db->insertID();

            $db->table('process_chemical_requirement_run_lines')->insert([
                'run_id' => $runId,
                'formulation_item_id' => $formulationItemId,
                'chemical_id' => $chemicalId,
                'dosage' => 100,
                'dosage_unit' => 'g/m',
                'calculation_method' => 'linear_dosage',
                'result_quantity' => null,
                'result_unit' => null,
                'line_status' => 'needs_review',
                'validation_note' => 'DEMO ONLY - dosage rule requires technical review; do not calculate or issue from this snapshot.',
                'line_snapshot_json' => json_encode([
                    'chemical_part_no' => self::CHEMICAL_PART_NO,
                    'dosage' => 100,
                    'dosage_unit' => 'g/m',
                    'rule_status' => 'needs_review',
                    'demo' => true,
                ], JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);

            if ($db->transStatus() === false) {
                throw new RuntimeException('Database menolak salah satu insert demo data.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    private function insertMovement(
        int $warehouseId,
        int $periodId,
        int $chemicalId,
        int $processId,
        string $type,
        float $quantity,
        string $note,
        string $reference,
        string $now
    ): void {
        $this->db->table('chemical_stock_movements')->insert([
            'warehouse_id' => $warehouseId,
            'period_id' => $periodId,
            'chemical_id' => $chemicalId,
            'production_batch_process_id' => $type === 'opening' ? null : $processId,
            'movement_type' => $type,
            'movement_purpose' => $type === 'opening' ? null : 'production',
            'quantity' => $quantity,
            'unit' => 'kg',
            'reference' => $reference,
            'note' => 'DEMO ONLY - ' . $note,
            'created_by' => null,
            'created_at' => $now,
        ]);
    }
}
