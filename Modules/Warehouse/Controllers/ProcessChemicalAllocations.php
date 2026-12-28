<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AccountingPeriodContext;
use DomainException;
use Throwable;

/**
 * Process-scoped chemical allocation. This is intentionally separate from
 * legacy formulation-reference movements so old balances are not rewritten.
 */
class ProcessChemicalAllocations extends BaseController
{
    private AccountingPeriodContext $periodContext;

    public function __construct()
    {
        $this->periodContext = new AccountingPeriodContext();
    }

    public function index()
    {
        $db = db_connect();
        $context = $this->periodContext->get();
        $period = $context['mode'] === 'period' ? $context['selected'] : null;
        $processes = [];
        $warehouses = [];
        $stocksByWarehouse = [];
        $allocations = [];

        if ($period !== null) {
            $processes = $db->table('production_batch_processes p')
                ->select('p.id AS process_id, p.process_code, p.process_type, p.status AS process_status, '
                    . 'p.formulation_detail_id, b.id AS batch_id, b.batch_code, b.batch_date, b.status AS batch_status, '
                    . 'd.part_no, d.version, h.group_name')
                ->join('production_batches b', 'b.id = p.batch_id')
                ->join('finishing_formulation_details d', 'd.id = p.formulation_detail_id')
                ->join('finishing_formulation_headers h', 'h.id = d.header_id')
                ->whereIn('p.status', ['planned', 'in_progress'])
                ->whereIn('b.status', ['draft', 'planned', 'in_progress'])
                ->orderBy('b.batch_date', 'DESC')
                ->orderBy('b.id', 'DESC')
                ->orderBy('p.id', 'ASC')
                ->get()->getResultArray();

            $warehouses = $db->table('chemical_warehouses')
                ->select('id, code, name')
                ->where('status', 'active')
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();

            $stocks = $db->table('chemical_warehouse_period_stocks s')
                ->select('s.warehouse_id, s.chemical_id, c.part_no, c.trade_name, s.quantity, s.allocated_quantity, s.unit, '
                    . '(s.quantity - s.allocated_quantity) AS available_quantity')
                ->join('chemicals c', 'c.id = s.chemical_id AND c.is_tracked = 1')
                ->join('chemical_warehouses w', 'w.id = s.warehouse_id AND w.status = "active"')
                ->where('s.period_id', (int) $period['id'])
                ->where('s.quantity >', 0)
                ->orderBy('w.name', 'ASC')
                ->orderBy('c.trade_name', 'ASC')
                ->get()->getResultArray();
            foreach ($stocks as $stock) {
                $stocksByWarehouse[(int) $stock['warehouse_id']][] = $stock;
            }

            $allocations = $db->table('chemical_warehouse_period_allocations a')
                ->select('a.id, a.warehouse_id, w.code AS warehouse_code, w.name AS warehouse_name, '
                    . 'a.chemical_id, c.part_no, c.trade_name, a.production_batch_process_id, '
                    . 'a.opening_quantity, a.quantity, a.unit, p.process_code, b.batch_code')
                ->join('chemical_warehouses w', 'w.id = a.warehouse_id')
                ->join('chemicals c', 'c.id = a.chemical_id')
                ->join('production_batch_processes p', 'p.id = a.production_batch_process_id')
                ->join('production_batches b', 'b.id = p.batch_id')
                ->where('a.period_id', (int) $period['id'])
                ->where('a.production_batch_process_id IS NOT NULL', null, false)
                ->where('a.quantity >', 0)
                ->orderBy('b.batch_code', 'ASC')
                ->orderBy('p.process_code', 'ASC')
                ->orderBy('c.trade_name', 'ASC')
                ->get()->getResultArray();
        }

        return $this->render('Modules\Warehouse\Views\process_chemical_allocations', [
            'title' => 'Chemical Allocation per Process',
            'periodContext' => $context,
            'period' => $period,
            'processes' => $processes,
            'warehouses' => $warehouses,
            'stocksByWarehouse' => $stocksByWarehouse,
            'allocations' => $allocations,
        ]);
    }

    public function store()
    {
        $processId = filter_var($this->request->getPost('process_id'), FILTER_VALIDATE_INT);
        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $chemicalId = filter_var($this->request->getPost('chemical_id'), FILTER_VALIDATE_INT);
        $action = trim((string) $this->request->getPost('allocation_action'));
        $quantity = $this->normalizeQuantity((string) $this->request->getPost('quantity'));

        if ($processId === false || $processId < 1 || $warehouseId === false || $warehouseId < 1
            || $chemicalId === false || $chemicalId < 1 || ! in_array($action, ['allocate', 'release'], true)
            || $quantity === null) {
            return redirect()->back()->withInput()->with('error', 'Data alokasi tidak valid. Periksa proses, gudang, bahan kimia, aksi, dan jumlah.');
        }

        $db = db_connect();
        $transactionDate = date('Y-m-d');
        try {
            $period = $this->periodContext->requireWritablePeriod($transactionDate);
            $db->transBegin();

            $process = $db->query(
                'SELECT p.id, p.process_code, p.status AS process_status, p.batch_id, b.batch_code, b.status AS batch_status
                 FROM production_batch_processes p
                 INNER JOIN production_batches b ON b.id = p.batch_id
                 WHERE p.id = ?
                 FOR UPDATE',
                [$processId]
            )->getRowArray();
            if ($process === null
                || ! in_array($process['process_status'], ['planned', 'in_progress'], true)
                || ! in_array($process['batch_status'], ['draft', 'planned', 'in_progress'], true)) {
                throw new DomainException('Process Batch tidak ditemukan atau statusnya tidak mengizinkan perubahan alokasi.');
            }

            $warehouse = $db->table('chemical_warehouses')
                ->where('id', $warehouseId)
                ->where('status', 'active')
                ->get()->getRowArray();
            if ($warehouse === null) {
                throw new DomainException('Gudang tidak ditemukan atau sudah nonaktif.');
            }

            $stock = $db->query(
                'SELECT s.quantity, s.allocated_quantity, s.unit, c.part_no, c.trade_name
                 FROM chemical_warehouse_period_stocks s
                 INNER JOIN chemicals c ON c.id = s.chemical_id AND c.is_tracked = 1
                 WHERE s.warehouse_id = ? AND s.period_id = ? AND s.chemical_id = ?
                 FOR UPDATE',
                [$warehouseId, (int) $period['id'], $chemicalId]
            )->getRowArray();
            if ($stock === null) {
                throw new DomainException('Bahan kimia tidak memiliki saldo pada gudang dan periode yang dipilih.');
            }

            $allocation = $db->query(
                'SELECT id, quantity, unit FROM chemical_warehouse_period_allocations
                 WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND production_batch_process_id = ?
                 FOR UPDATE',
                [$warehouseId, (int) $period['id'], $chemicalId, $processId]
            )->getRowArray();

            if (strtoupper((string) $stock['unit']) !== strtoupper((string) ($allocation['unit'] ?? $stock['unit']))) {
                throw new DomainException('Satuan stok dan alokasi tidak sama.');
            }

            if ($action === 'allocate') {
                $db->query(
                    'UPDATE chemical_warehouse_period_stocks
                     SET allocated_quantity = allocated_quantity + ?, updated_at = NOW()
                     WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?
                       AND quantity - allocated_quantity >= ?',
                    [$quantity, $warehouseId, (int) $period['id'], $chemicalId, $quantity]
                );
                if ($db->affectedRows() !== 1) {
                    throw new DomainException('Available stok tidak mencukupi untuk alokasi ini.');
                }

                if ($allocation === null) {
                    $db->table('chemical_warehouse_period_allocations')->insert([
                        'warehouse_id' => $warehouseId,
                        'period_id' => (int) $period['id'],
                        'chemical_id' => $chemicalId,
                        'formulation_reference' => 'PROCESS:' . $processId,
                        'production_batch_process_id' => $processId,
                        'opening_quantity' => 0,
                        'quantity' => $quantity,
                        'unit' => $stock['unit'],
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                } else {
                    $db->query(
                        'UPDATE chemical_warehouse_period_allocations
                         SET quantity = quantity + ?, updated_at = NOW() WHERE id = ?',
                        [$quantity, (int) $allocation['id']]
                    );
                }
            } else {
                if ($allocation === null
                    || strtoupper((string) $allocation['unit']) !== strtoupper((string) $stock['unit'])
                    || $this->quantityToMilli((string) $allocation['quantity']) < $this->quantityToMilli($quantity)
                    || $this->quantityToMilli((string) $stock['allocated_quantity']) < $this->quantityToMilli($quantity)) {
                    throw new DomainException('Jumlah release melebihi alokasi proses atau saldo allocated gudang.');
                }

                $db->query(
                    'UPDATE chemical_warehouse_period_allocations
                     SET quantity = quantity - ?, updated_at = NOW()
                     WHERE id = ? AND quantity >= ?',
                    [$quantity, (int) $allocation['id'], $quantity]
                );
                if ($db->affectedRows() !== 1) {
                    throw new DomainException('Alokasi berubah saat diproses. Muat ulang dan coba kembali.');
                }
                $db->query(
                    'UPDATE chemical_warehouse_period_stocks
                     SET allocated_quantity = allocated_quantity - ?, updated_at = NOW()
                     WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND allocated_quantity >= ?',
                    [$quantity, $warehouseId, (int) $period['id'], $chemicalId, $quantity]
                );
                if ($db->affectedRows() !== 1) {
                    throw new DomainException('Saldo allocated gudang berubah saat diproses.');
                }
            }

            $db->table('chemical_stock_movements')->insert([
                'warehouse_id' => $warehouseId,
                'period_id' => (int) $period['id'],
                'chemical_id' => $chemicalId,
                'production_batch_process_id' => $processId,
                'movement_type' => $action,
                'movement_purpose' => 'production',
                'quantity' => $quantity,
                'unit' => $stock['unit'],
                'reference' => $process['batch_code'] . '/' . $process['process_code'],
                'note' => ($action === 'allocate' ? 'Alokasi' : 'Release alokasi')
                    . ' process ID ' . $processId,
                'created_by' => session()->get('user_id') ?: null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak transaksi alokasi chemical.');
            }
            $db->transCommit();

            return redirect()->to('/warehouse/process-chemical-allocations')->with(
                'success',
                ($action === 'allocate' ? 'Chemical berhasil dialokasikan ke ' : 'Alokasi chemical berhasil dilepas dari ')
                    . $process['batch_code'] . ' / ' . $process['process_code'] . '.'
            );
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', '[ProcessChemicalAllocations::store] ' . $exception->getMessage());
            return redirect()->back()->withInput()->with('error', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Transaksi alokasi gagal. Periksa data dan coba kembali.');
        }
    }


    /**
     * Issue physical chemical stock from one exact process allocation.
     */
    public function issue()
    {
        $allocationId = filter_var($this->request->getPost('allocation_id'), FILTER_VALIDATE_INT);
        $quantity = $this->normalizeQuantity((string) $this->request->getPost('quantity'));
        $note = trim((string) $this->request->getPost('note'));
        if ($allocationId === false || $allocationId < 1 || $quantity === null) {
            return redirect()->back()->withInput()->with('error', 'Data issue tidak valid. Pilih alokasi dan jumlah yang benar.');
        }

        $db = db_connect();
        try {
            $period = $this->periodContext->requireWritablePeriod(date('Y-m-d'));
            $db->transBegin();

            $lockedPeriod = $db->query(
                'SELECT id, status FROM accounting_periods WHERE id = ? FOR UPDATE',
                [(int) $period['id']]
            )->getRowArray();
            if ($lockedPeriod === null || $lockedPeriod['status'] !== 'open') {
                throw new DomainException('Periode akuntansi sudah ditutup atau tidak tersedia.');
            }

            $allocationIdentity = $db->table('chemical_warehouse_period_allocations')
                ->select('production_batch_process_id, warehouse_id, chemical_id, period_id')
                ->where('id', $allocationId)
                ->where('period_id', (int) $period['id'])
                ->where('production_batch_process_id IS NOT NULL', null, false)
                ->get()->getRowArray();
            if ($allocationIdentity === null) {
                throw new DomainException('Alokasi process tidak ditemukan pada periode aktif.');
            }

            $process = $db->query(
                'SELECT p.id, p.process_code, p.status AS process_status, b.batch_code, b.status AS batch_status
                 FROM production_batch_processes p
                 INNER JOIN production_batches b ON b.id = p.batch_id
                 WHERE p.id = ?
                 FOR UPDATE',
                [(int) $allocationIdentity['production_batch_process_id']]
            )->getRowArray();
            if ($process === null
                || ! in_array($process['process_status'], ['planned', 'in_progress'], true)
                || ! in_array($process['batch_status'], ['draft', 'planned', 'in_progress'], true)) {
                throw new DomainException('Process Batch tidak mengizinkan issue.');
            }

            // Keep the same stock-before-allocation lock order as allocation/release.
            $stock = $db->query(
                'SELECT s.quantity, s.allocated_quantity, s.unit, w.status AS warehouse_status
                 FROM chemical_warehouse_period_stocks s
                 INNER JOIN chemical_warehouses w ON w.id = s.warehouse_id
                 WHERE s.warehouse_id = ? AND s.period_id = ? AND s.chemical_id = ?
                 FOR UPDATE',
                [(int) $allocationIdentity['warehouse_id'], (int) $period['id'], (int) $allocationIdentity['chemical_id']]
            )->getRowArray();
            if ($stock === null || $stock['warehouse_status'] !== 'active') {
                throw new DomainException('Saldo stok tidak ditemukan atau gudang tidak aktif.');
            }

            $allocation = $db->query(
                'SELECT a.id, a.warehouse_id, a.period_id, a.chemical_id, a.production_batch_process_id,
                        a.quantity, a.unit, c.trade_name
                 FROM chemical_warehouse_period_allocations a
                 INNER JOIN chemicals c ON c.id = a.chemical_id AND c.is_tracked = 1
                 WHERE a.id = ? AND a.period_id = ? AND a.production_batch_process_id = ?
                 FOR UPDATE',
                [$allocationId, (int) $period['id'], (int) $process['id']]
            )->getRowArray();
            if ($allocation === null
                || strtoupper((string) $stock['unit']) !== strtoupper((string) $allocation['unit'])) {
                throw new DomainException('Alokasi tidak valid atau satuan stok berbeda dengan alokasi.');
            }

            $issueMilli = $this->quantityToMilli($quantity);
            if ($issueMilli > $this->quantityToMilli((string) $allocation['quantity'])
                || $issueMilli > $this->quantityToMilli((string) $stock['allocated_quantity'])
                || $issueMilli > $this->quantityToMilli((string) $stock['quantity'])) {
                throw new DomainException('Jumlah issue melebihi sisa alokasi, allocated gudang, atau stok fisik.');
            }

            $db->query(
                'UPDATE chemical_warehouse_period_allocations
                 SET quantity = quantity - ?, updated_at = NOW()
                 WHERE id = ? AND quantity >= ?',
                [$quantity, $allocationId, $quantity]
            );
            if ($db->affectedRows() !== 1) {
                throw new DomainException('Saldo alokasi berubah. Muat ulang sebelum issue.');
            }
            $db->query(
                'UPDATE chemical_warehouse_period_stocks
                 SET quantity = quantity - ?, allocated_quantity = allocated_quantity - ?, updated_at = NOW()
                 WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?
                   AND quantity >= ? AND allocated_quantity >= ?',
                [$quantity, $quantity, (int) $allocation['warehouse_id'], (int) $period['id'],
                    (int) $allocation['chemical_id'], $quantity, $quantity]
            );
            if ($db->affectedRows() !== 1) {
                throw new DomainException('Saldo stok berubah. Transaksi issue dibatalkan.');
            }

            $now = date('Y-m-d H:i:s');
            $reference = $process['batch_code'] . '/' . $process['process_code'] . '/ALLOC-' . $allocationId;
            $db->table('chemical_stock_movements')->insert([
                'warehouse_id' => (int) $allocation['warehouse_id'],
                'period_id' => (int) $period['id'],
                'chemical_id' => (int) $allocation['chemical_id'],
                'production_batch_process_id' => (int) $process['id'],
                'movement_type' => 'out',
                'movement_purpose' => 'production',
                'quantity' => $quantity,
                'unit' => $stock['unit'],
                'reference' => $reference,
                'note' => 'Chemical issue dari allocation #' . $allocationId . ($note !== '' ? ' — ' . mb_substr($note, 0, 500) : ''),
                'created_by' => session()->get('user_id') ?: null,
                'created_at' => $now,
            ]);
            $movementId = (int) $db->insertID();
            $db->table('process_chemical_issues')->insert([
                'production_batch_process_id' => (int) $process['id'],
                'allocation_id' => $allocationId,
                'warehouse_id' => (int) $allocation['warehouse_id'],
                'period_id' => (int) $period['id'],
                'chemical_id' => (int) $allocation['chemical_id'],
                'movement_id' => $movementId,
                'issued_quantity' => $quantity,
                'unit' => $stock['unit'],
                'note' => $note !== '' ? mb_substr($note, 0, 500) : null,
                'issued_by' => session()->get('user_id') ?: null,
                'issued_at' => $now,
            ]);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak transaksi chemical issue.');
            }
            $db->transCommit();
            return redirect()->to('/warehouse/process-chemical-allocations')->with(
                'success',
                'Issue ' . $quantity . ' ' . $stock['unit'] . ' ' . $allocation['trade_name']
                    . ' berhasil dicatat untuk ' . $process['batch_code'] . ' / ' . $process['process_code'] . '.'
            );
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', '[ProcessChemicalAllocations::issue] ' . $exception->getMessage());
            return redirect()->back()->withInput()->with('error', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Chemical issue gagal. Seluruh perubahan stok dibatalkan.');
        }
    }

    private function quantityToMilli(string $value): int
    {
        $parts = explode('.', number_format((float) $value, 3, '.', ''));
        return ((int) $parts[0] * 1000) + (int) ($parts[1] ?? 0);
    }

    private function normalizeQuantity(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || preg_match('/^\d+(?:[.,]\d{1,3})?$/', $value) !== 1) {
            return null;
        }
        $value = str_replace(',', '.', $value);
        if ((float) $value <= 0) {
            return null;
        }
        return number_format((float) $value, 3, '.', '');
    }
}
