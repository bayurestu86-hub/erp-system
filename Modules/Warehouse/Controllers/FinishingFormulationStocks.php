<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AccountingPeriodContext;
use DomainException;
use Modules\Accounting\Models\AccountingPeriodModel;
use Modules\Warehouse\Models\ChemicalWarehouseModel;
use Modules\Warehouse\Models\FormulationTypeWarehouseSettingsModel;
use Throwable;

class FinishingFormulationStocks extends BaseController
{
    private const MAX_QUANTITY_MILLI = 999999999999999;
    private const PERIODS_TABLE = 'finishing_formulation_stock_periods';
    private const BALANCES_TABLE = 'finishing_formulation_stock_period_balances';
    private const MOVEMENTS_TABLE = 'finishing_formulation_stock_movements';

    private ChemicalWarehouseModel $warehouses;
    private AccountingPeriodContext $periodContext;

    public function __construct()
    {
        $this->warehouses = new ChemicalWarehouseModel();
        $this->periodContext = new AccountingPeriodContext();
    }

    public function index()
    {
        $warehouses = $this->warehouses->orderBy('name', 'ASC')->findAll();
        $requestedWarehouseId = filter_var($this->request->getGet('warehouse_id'), FILTER_VALIDATE_INT);
        $defaultWarehouse = null;
        foreach ($warehouses as $candidate) {
            if ($candidate['status'] === 'active') {
                $defaultWarehouse = $candidate;
                break;
            }
        }
        $defaultWarehouse ??= $warehouses[0] ?? null;
        $warehouseId = $requestedWarehouseId !== false && $requestedWarehouseId > 0
            ? (int) $requestedWarehouseId
            : (int) ($defaultWarehouse['id'] ?? 0);
        $warehouse = null;
        foreach ($warehouses as $candidate) {
            if ((int) $candidate['id'] === $warehouseId) {
                $warehouse = $candidate;
                break;
            }
        }
        if ($warehouseId > 0 && $warehouse === null) {
            return redirect()->to('/warehouse/formulation-stocks')
                ->with('error', 'Gudang yang dipilih tidak ditemukan.');
        }

        $periodContext = $this->periodContext->get();
        $stockSummary = [
            'formulation_count' => 0,
            'opening_total'     => 0,
            'incoming_total'    => 0,
            'outgoing_total'    => 0,
            'ending_total'      => 0,
        ];

        if ($warehouse !== null && $periodContext['mode'] === 'period' && $periodContext['selected'] !== null) {
            $this->ensurePeriodBalances($warehouseId, $periodContext['selected']);
            $periodId = (int) $periodContext['selected']['id'];

            $summaryRow = db_connect()->table(self::BALANCES_TABLE . ' s')
                ->select('COUNT(DISTINCT s.formulation_detail_id) AS formulation_count,
                    COALESCE(SUM(s.opening_quantity), 0) AS opening_total,
                    COALESCE(SUM(s.quantity), 0) AS ending_total,
                    (SELECT COALESCE(SUM(m.quantity), 0) FROM ' . self::MOVEMENTS_TABLE . ' m
                        WHERE m.warehouse_id = s.warehouse_id AND m.period_id = s.period_id
                        AND m.movement_type IN ("production_in", "adjust_in")) AS incoming_total,
                    (SELECT COALESCE(SUM(m.quantity), 0) FROM ' . self::MOVEMENTS_TABLE . ' m
                        WHERE m.warehouse_id = s.warehouse_id AND m.period_id = s.period_id
                        AND m.movement_type IN ("issue", "adjust_out")) AS outgoing_total', false)
                ->where('s.warehouse_id', $warehouseId)
                ->where('s.period_id', $periodId)
                ->get()
                ->getRowArray();

            if ($summaryRow) {
                $stockSummary = $summaryRow;
            }
        }

        $formulationsQuery = db_connect()->table('finishing_formulation_details d')
            ->select('d.id, d.part_no, d.version, d.status, d.tag, d.last_used, h.group_name, h.process_name, h.segment')
            ->join('finishing_formulation_headers h', 'h.id = d.header_id');

        if ($warehouseId > 0) {
            $settingsModel = new FormulationTypeWarehouseSettingsModel();
            $assignedWarehouses = $settingsModel->getWarehouseIdsForType('finishing');

            log_message('debug', '[FinishingFormulationStocks::index] WarehouseId: ' . $warehouseId);
            log_message('debug', '[FinishingFormulationStocks::index] AssignedWarehouses: ' . json_encode($assignedWarehouses));

            if (!empty($assignedWarehouses)) {
                if (!in_array($warehouseId, $assignedWarehouses, true)) {
                    log_message('debug', '[FinishingFormulationStocks::index] Warehouse not in assigned list - filtering out all formulations');
                    $formulationsQuery->where('0 = 1', null, false);
                } else {
                    log_message('debug', '[FinishingFormulationStocks::index] Warehouse IS in assigned list - showing formulations');
                }
            } else {
                log_message('debug', '[FinishingFormulationStocks::index] No assigned warehouses - showing all formulations');
            }
        }

        $formulations = $formulationsQuery->orderBy('d.part_no', 'ASC')
            ->orderBy('d.version', 'DESC')
            ->get()
            ->getResultArray();
        $defaultDate = date('Y-m-d');
        if ($periodContext['mode'] === 'period' && $periodContext['selected'] !== null) {
            $period = $periodContext['selected'];
            if ($defaultDate < $period['start_date'] || $defaultDate > $period['end_date']) {
                $defaultDate = $period['start_date'];
            }
        }

        return $this->render('Modules\Warehouse\Views\finishing_formulation_stocks', [
            'title'          => 'Stok Formulasi Finishing',
            'warehouses'     => $warehouses,
            'warehouse'      => $warehouse,
            'periodContext'  => $periodContext,
            'stockSummary'   => $stockSummary,
            'formulations'   => $formulations,
            'defaultDate'    => $defaultDate,
        ]);
    }

    public function stockDatatable()
    {
        $draw = max(0, (int) $this->request->getPost('draw'));
        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $period = $this->selectedPeriod();
        if ($warehouseId === false || $warehouseId < 1 || $period === null) {
            return $this->emptyDatatable($draw);
        }

        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $searchData = $this->request->getPost('search');
        $search = is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '';
        $orderData = $this->request->getPost('order');
        $order = is_array($orderData) ? ($orderData[0] ?? []) : [];
        $columns = [
            1 => 'd.part_no',
            2 => 'd.version',
            3 => 'h.group_name',
            4 => 'h.process_name',
            5 => 'h.segment',
            6 => 'd.tag',
            7 => 'd.status',
            8 => 'd.last_used',
            9 => 'opening_quantity',
            10 => 'incoming_quantity',
            11 => 'outgoing_quantity',
            12 => 'stock_quantity',
        ];
        $orderBy = $columns[(int) ($order['column'] ?? 1)] ?? 'd.part_no';
        $direction = strtolower((string) ($order['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

        $db = db_connect();
        $builder = $db->table('finishing_formulation_details d')
            ->join('finishing_formulation_headers h', 'h.id = d.header_id')
            ->join(
                self::BALANCES_TABLE . ' s',
                's.formulation_detail_id = d.id AND s.warehouse_id = ' . (int) $warehouseId
                    . ' AND s.period_id = ' . (int) $period['id'],
                'left',
                false
            );

        if ($warehouseId > 0) {
            $settingsModel = new FormulationTypeWarehouseSettingsModel();
            $assignedWarehouses = $settingsModel->getWarehouseIdsForType('finishing');

            if (!empty($assignedWarehouses)) {
                if (!in_array($warehouseId, $assignedWarehouses, true)) {
                    $builder->where('0 = 1', null, false);
                }
            }
        }

        $totalRecords = (clone $builder)->countAllResults();
        if ($search !== '') {
            $builder->groupStart()
                ->like('d.part_no', $search)
                ->orLike('h.group_name', $search)
                ->orLike('h.process_name', $search)
                ->orLike('d.status', $search)
                ->groupEnd();
        }
        $filteredRecords = (clone $builder)->countAllResults();
        $builder->select(
            'd.id AS formulation_detail_id, d.part_no, d.version, d.status, d.tag, d.last_used, '
                . 'h.group_name, h.process_name, h.segment, '
                . 'COALESCE(s.opening_quantity, 0) / 1000 AS opening_quantity, '
                . 'COALESCE(s.quantity, 0) / 1000 AS stock_quantity, '
                . '(SELECT COALESCE(SUM(m.quantity), 0) FROM ' . self::MOVEMENTS_TABLE . ' m '
                . 'WHERE m.warehouse_id = ' . (int) $warehouseId
                . ' AND m.period_id = ' . (int) $period['id']
                . ' AND m.formulation_detail_id = d.id '
                . "AND m.movement_type IN ('production_in', 'adjust_in')) / 1000 AS incoming_quantity, "
                . '(SELECT COALESCE(SUM(m.quantity), 0) FROM ' . self::MOVEMENTS_TABLE . ' m '
                . 'WHERE m.warehouse_id = ' . (int) $warehouseId
                . ' AND m.period_id = ' . (int) $period['id']
                . ' AND m.formulation_detail_id = d.id '
                . "AND m.movement_type IN ('issue', 'adjust_out')) / 1000 AS outgoing_quantity",
            false
        )->orderBy($orderBy, $direction);
        if ($length !== -1) {
            $builder->limit($length, $start);
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $builder->get()->getResultArray(),
        ]);
    }

    public function movementDatatable()
    {
        $draw = max(0, (int) $this->request->getPost('draw'));
        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $period = $this->selectedPeriod();
        if ($warehouseId === false || $warehouseId < 1 || $period === null) {
            return $this->emptyDatatable($draw);
        }

        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $searchData = $this->request->getPost('search');
        $search = is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '';
        $orderData = $this->request->getPost('order');
        $order = is_array($orderData) ? ($orderData[0] ?? []) : [];
        $columns = [
            1 => 'm.transaction_date',
            2 => 'd.part_no',
            3 => 'd.version',
            4 => 'm.movement_type',
            5 => 'm.reference',
            6 => 'm.quantity',
            7 => 'u.full_name',
        ];
        $orderBy = $columns[(int) ($order['column'] ?? 1)] ?? 'm.transaction_date';
        $direction = strtolower((string) ($order['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $builder = db_connect()->table(self::MOVEMENTS_TABLE . ' m')
            ->join('finishing_formulation_details d', 'd.id = m.formulation_detail_id')
            ->join('users u', 'u.id = m.created_by', 'left')
            ->where('m.warehouse_id', (int) $warehouseId)
            ->where('m.period_id', (int) $period['id']);
        $totalRecords = (clone $builder)->countAllResults();
        if ($search !== '') {
            $builder->groupStart()
                ->like('d.part_no', $search)
                ->orLike('m.reference', $search)
                ->orLike('m.note', $search)
                ->orLike('m.movement_type', $search)
                ->groupEnd();
        }
        $filteredRecords = (clone $builder)->countAllResults();
        $builder->select('m.id, m.transaction_date, m.movement_type, m.quantity / 1000 AS quantity, m.reference, m.note, d.part_no, d.version, u.full_name AS created_by_name')
            ->orderBy($orderBy, $direction);
        if ($length !== -1) {
            $builder->limit($length, $start);
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $builder->get()->getResultArray(),
        ]);
    }

    public function storeMovement()
    {
        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $detailId = filter_var($this->request->getPost('formulation_detail_id'), FILTER_VALIDATE_INT);
        $movementType = trim($this->postString('movement_type'));
        $transactionDate = trim($this->postString('transaction_date'));
        $quantity = trim($this->postString('quantity'));
        $reference = trim($this->postString('reference'));
        $note = trim($this->postString('note'));
        $redirect = '/warehouse/formulation-stocks' . ($warehouseId !== false && $warehouseId > 0 ? '?warehouse_id=' . $warehouseId : '');

        if (
            $warehouseId === false || $warehouseId < 1
            || $detailId === false || $detailId < 1
            || ! in_array($movementType, ['opening', 'production_in', 'issue', 'adjust_in', 'adjust_out'], true)
            || preg_match('/^\d{1,12}(?:\.\d{1,3})?$/', $quantity) !== 1
            || mb_strlen($reference) < 1 || mb_strlen($reference) > 100
            || mb_strlen($note) > 2000
            || ! $this->isValidDate($transactionDate)
        ) {
            return redirect()->to($redirect)->withInput()->with('error', 'Lengkapi gudang, versi formulasi, jenis, tanggal, jumlah KG, dan referensi dengan benar.');
        }
        $quantityMilli = $this->quantityInMilli($quantity);
        if ($quantityMilli < 1) {
            return redirect()->to($redirect)->withInput()->with('error', 'Jumlah harus lebih besar dari 0 KG.');
        }

        $warehouse = $this->warehouses->find((int) $warehouseId);
        if ($warehouse === null || $warehouse['status'] !== 'active') {
            return redirect()->to($redirect)->withInput()->with('error', 'Gudang tidak ditemukan atau nonaktif.');
        }
        $formulation = db_connect()->table('finishing_formulation_details')
            ->where('id', (int) $detailId)
            ->get()
            ->getRowArray();
        if ($formulation === null) {
            return redirect()->to($redirect)->withInput()->with('error', 'Versi formulasi tidak ditemukan.');
        }

        try {
            $period = $this->periodContext->requireWritablePeriod($transactionDate);
            $this->ensurePeriodBalances((int) $warehouseId, $period);
        } catch (DomainException $exception) {
            return redirect()->to($redirect)->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Finishing formulation stock period initialization failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->to($redirect)->withInput()->with('error', 'Saldo periode formulasi gagal disiapkan.');
        }

        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $db->table(self::BALANCES_TABLE)->ignore()->insert([
                'warehouse_id'          => (int) $warehouseId,
                'period_id'             => (int) $period['id'],
                'formulation_detail_id' => (int) $detailId,
                'opening_quantity'      => 0,
                'quantity'              => 0,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
            $balance = $db->query(
                'SELECT opening_quantity, quantity FROM ' . self::BALANCES_TABLE
                    . ' WHERE warehouse_id = ? AND period_id = ? AND formulation_detail_id = ? FOR UPDATE',
                [(int) $warehouseId, (int) $period['id'], (int) $detailId]
            )->getRowArray();
            if ($balance === null) {
                throw new \RuntimeException('Saldo formulasi tidak dapat dikunci.');
            }

            $openingMilli = $this->quantityInMilli((string) $balance['opening_quantity']);
            $stockMilli = $this->quantityInMilli((string) $balance['quantity']);
            if ($movementType === 'opening') {
                $hasRegularMovement = $db->table(self::MOVEMENTS_TABLE)
                    ->where('warehouse_id', (int) $warehouseId)
                    ->where('period_id', (int) $period['id'])
                    ->where('formulation_detail_id', (int) $detailId)
                    ->where('movement_type !=', 'opening')
                    ->countAllResults() > 0;
                if ($hasRegularMovement) {
                    throw new DomainException('Saldo awal hanya dapat dicatat sebelum transaksi stok lainnya pada periode ini.');
                }
                $openingMilli += $quantityMilli;
                $stockMilli += $quantityMilli;
            } elseif (in_array($movementType, ['production_in', 'adjust_in'], true)) {
                $stockMilli += $quantityMilli;
            } else {
                if ($stockMilli < $quantityMilli) {
                    throw new DomainException('Stok formulasi tidak mencukupi untuk transaksi keluar.');
                }
                $stockMilli -= $quantityMilli;
            }
            if ($openingMilli > self::MAX_QUANTITY_MILLI || $stockMilli > self::MAX_QUANTITY_MILLI) {
                throw new DomainException('Saldo formulasi melebihi batas maksimum.');
            }

            $db->table(self::BALANCES_TABLE)
                ->where('warehouse_id', (int) $warehouseId)
                ->where('period_id', (int) $period['id'])
                ->where('formulation_detail_id', (int) $detailId)
                ->update([
                    'opening_quantity' => $this->quantityFromMilli($openingMilli),
                    'quantity'         => $this->quantityFromMilli($stockMilli),
                    'updated_at'       => $now,
                ]);
            $db->table(self::MOVEMENTS_TABLE)->insert([
                'warehouse_id'          => (int) $warehouseId,
                'period_id'             => (int) $period['id'],
                'formulation_detail_id' => (int) $detailId,
                'movement_type'         => $movementType,
                'transaction_date'      => $transactionDate,
                'quantity'              => $this->quantityFromMilli($quantityMilli),
                'reference'             => $reference,
                'note'                  => $note !== '' ? $note : null,
                'created_by'            => session()->get('user_id') ?: null,
                'created_at'            => $now,
            ]);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak transaksi stok formulasi.');
            }
            $db->transCommit();
        } catch (DomainException $exception) {
            $db->transRollback();
            return redirect()->to($redirect)->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Finishing formulation stock movement failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->to($redirect)->withInput()->with('error', 'Transaksi stok formulasi gagal disimpan.');
        }

        $labels = [
            'opening'      => 'Saldo awal',
            'production_in' => 'Penerimaan hasil formulasi',
            'issue'        => 'Pengeluaran formulasi',
            'adjust_in'    => 'Adjustment bertambah',
            'adjust_out'   => 'Adjustment berkurang',
        ];
        return redirect()->to($redirect)->with('success', $labels[$movementType] . ' berhasil dicatat.');
    }

    private function selectedPeriod(): ?array
    {
        $context = $this->periodContext->get();
        return $context['mode'] === 'period' ? $context['selected'] : null;
    }

    private function ensurePeriodBalances(int $warehouseId, array $selectedPeriod): void
    {
        $periods = (new AccountingPeriodModel())->orderBy('start_date', 'ASC')->findAll();
        $selectedIndex = null;
        foreach ($periods as $index => $period) {
            if ((int) $period['id'] === (int) $selectedPeriod['id']) {
                $selectedIndex = $index;
                break;
            }
        }
        if ($selectedIndex === null) {
            throw new DomainException('Periode akuntansi tidak ditemukan.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            for ($index = 0; $index <= $selectedIndex; $index++) {
                $period = $periods[$index];
                $db->table(self::PERIODS_TABLE)->ignore()->insert([
                    'warehouse_id' => $warehouseId,
                    'period_id'    => (int) $period['id'],
                    'source_period_id' => $index > 0 ? (int) $periods[$index - 1]['id'] : null,
                    'created_by'   => session()->get('user_id') ?: null,
                    'created_at'   => date('Y-m-d H:i:s'),
                ]);
                $created = $db->affectedRows() === 1;
                if (! $created || $index === 0) {
                    continue;
                }

                $previousPeriodId = (int) $periods[$index - 1]['id'];
                $previousBalances = $db->table(self::BALANCES_TABLE)
                    ->where('warehouse_id', $warehouseId)
                    ->where('period_id', $previousPeriodId)
                    ->get()
                    ->getResultArray();
                foreach ($previousBalances as $balance) {
                    $db->table(self::BALANCES_TABLE)->ignore()->insert([
                        'warehouse_id'          => $warehouseId,
                        'period_id'             => (int) $period['id'],
                        'formulation_detail_id' => (int) $balance['formulation_detail_id'],
                        'opening_quantity'      => $balance['quantity'],
                        'quantity'              => $balance['quantity'],
                        'created_at'            => $period['start_date'] . ' 00:00:00',
                        'updated_at'            => $period['start_date'] . ' 00:00:00',
                    ]);
                }
            }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak inisialisasi periode stok formulasi.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    private function emptyDatatable(int $draw)
    {
        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => 0,
            'recordsFiltered' => 0,
            'data'            => [],
        ]);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function quantityInMilli(string $quantity): int
    {
        [$whole, $fraction] = array_pad(explode('.', $quantity, 2), 2, '');
        return ((int) $whole * 1000) + (int) str_pad(substr($fraction, 0, 3), 3, '0');
    }

    private function quantityFromMilli(int $quantity): string
    {
        return intdiv($quantity, 1000) . '.' . str_pad((string) ($quantity % 1000), 3, '0', STR_PAD_LEFT);
    }

    private function postString(string $key): string
    {
        $value = $this->request->getPost($key);
        return is_scalar($value) ? (string) $value : '';
    }

    public function storeOpeningBalance()
    {
        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $formulationDetailId = filter_var($this->request->getPost('formulation_detail_id'), FILTER_VALIDATE_INT);
        $quantityInput = trim($this->postString('quantity'));
        $reopenForm = $this->request->getPost('reopen_form') === '1';

        if ($warehouseId === false || $warehouseId < 1) {
            return redirect()->back()->withInput()->with('error', 'Gudang tidak valid.');
        }

        $warehouse = $this->warehouses->find($warehouseId);
        if ($warehouse === null) {
            return redirect()->back()->withInput()->with('error', 'Gudang tidak ditemukan.');
        }
        if ($warehouse['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Gudang tidak aktif.');
        }

        $period = $this->selectedPeriod();
        if ($period === null) {
            return redirect()->back()->withInput()->with('error', 'Pilih periode akuntansi terlebih dahulu.');
        }
        if ($period['status'] !== 'open') {
            return redirect()->back()->withInput()->with('error', 'Periode ini sudah ditutup.');
        }

        if ($formulationDetailId === false || $formulationDetailId < 1) {
            return redirect()->back()->withInput()->with('error', 'Formulasi tidak valid.');
        }

        $formulation = db_connect()->table('finishing_formulation_details')
            ->where('id', $formulationDetailId)
            ->get()
            ->getRowArray();
        if ($formulation === null) {
            return redirect()->back()->withInput()->with('error', 'Formulasi tidak ditemukan.');
        }

        if (!is_numeric($quantityInput) || (float) $quantityInput <= 0) {
            return redirect()->back()->withInput()->with('error', 'Jumlah harus berupa angka positif.');
        }
        $quantityMilli = $this->quantityInMilli($quantityInput);
        if ($quantityMilli <= 0 || $quantityMilli > self::MAX_QUANTITY_MILLI) {
            return redirect()->back()->withInput()->with('error', 'Jumlah tidak valid (0 - 999,999,999,999.999).');
        }

        $db = db_connect();
        $db->transStart();
        try {
            $this->ensurePeriodBalances($warehouseId, $period);

            // Cek apakah sudah ada saldo awal untuk formulasi ini
            $existingBalance = $db->table(self::BALANCES_TABLE)
                ->where('warehouse_id', $warehouseId)
                ->where('period_id', $period['id'])
                ->where('formulation_detail_id', $formulationDetailId)
                ->get()
                ->getRowArray();

            if ($existingBalance && (int) $existingBalance['opening_quantity'] > 0) {
                return redirect()->back()->withInput()->with('error', 'Saldo awal untuk formulasi ini sudah tercatat.');
            }

            // Insert transaksi opening
            $db->table(self::MOVEMENTS_TABLE)->insert([
                'warehouse_id' => $warehouseId,
                'period_id' => $period['id'],
                'formulation_detail_id' => $formulationDetailId,
                'movement_type' => 'opening',
                'transaction_date' => $period['start_date'],
                'quantity' => $quantityMilli,
                'reference' => 'Saldo Awal',
                'note' => null,
                'created_by' => session()->get('user_id') ?: null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            // Update balance
            if ($existingBalance) {
                $db->table(self::BALANCES_TABLE)
                    ->where('id', $existingBalance['id'])
                    ->update([
                        'opening_quantity' => $quantityMilli,
                        'quantity' => (int) $existingBalance['quantity'] + $quantityMilli,
                    ]);
            } else {
                $db->table(self::BALANCES_TABLE)->insert([
                    'warehouse_id' => $warehouseId,
                    'period_id' => $period['id'],
                    'formulation_detail_id' => $formulationDetailId,
                    'opening_quantity' => $quantityMilli,
                    'quantity' => $quantityMilli,
                ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan saldo awal formulasi.');
            }
            $db->transCommit();

            $redirectUrl = site_url('warehouse/formulation-stocks?warehouse_id=' . $warehouseId);
            if ($reopenForm) {
                $redirectUrl .= '&reopen_opening_form=1';
            }

            return redirect()->to($redirectUrl);
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Failed to store formulation opening balance: ' . $exception->getMessage());
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan saldo awal formulasi.');
        }
    }
}
