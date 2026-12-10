<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AccountingPeriodContext;
use DomainException;
use Modules\Accounting\Models\AccountingPeriodModel;
use Modules\Warehouse\Models\ChemicalModel;
use Modules\Warehouse\Models\ChemicalWarehouseModel;
use Throwable;

class ChemicalWarehouses extends BaseController
{
    private ChemicalWarehouseModel $warehouses;
    private ChemicalModel $chemicals;
    private AccountingPeriodContext $periodContext;

    public function __construct()
    {
        $this->warehouses = new ChemicalWarehouseModel();
        $this->chemicals = new ChemicalModel();
        $this->periodContext = new AccountingPeriodContext();
    }

    public function index()
    {
        return $this->render('Modules\Warehouse\Views\chemical_warehouses', [
            'title' => 'Gudang Kimia',
        ]);
    }

    public function datatable()
    {
        $draw = max(0, (int) $this->request->getPost('draw'));
        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $searchData = $this->request->getPost('search');
        $search = is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '';
        $order = $this->request->getPost('order');
        $orderColumn = (int) ($order[0]['column'] ?? 1);
        $orderDirection = strtolower((string) ($order[0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $orderColumns = [1 => 'code', 2 => 'name', 3 => 'location', 4 => 'status'];
        $orderBy = $orderColumns[$orderColumn] ?? 'name';
        $db = $this->warehouses->db;

        $totalRecords = $db->table('chemical_warehouses')->countAllResults();
        $builder = $db->table('chemical_warehouses');
        if ($search !== '') {
            $builder->groupStart()
                ->like('code', $search)
                ->orLike('name', $search)
                ->orLike('location', $search)
                ->orLike('status', $search)
                ->groupEnd();
        }
        $filteredRecords = $builder->countAllResults(false);
        $builder->select('id, code, name, location, description, status')
            ->orderBy($orderBy, $orderDirection);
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

    public function store()
    {
        $data = $this->validatedWarehouse();
        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data['code'] = strtoupper($data['code']);
        if (! $this->warehouses->insert($data)) {
            return redirect()->back()->withInput()->with('errors', $this->warehouses->errors());
        }

        return redirect()->to('/warehouse/chemical-warehouses')->with('success', 'Gudang kimia berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->warehouses->find($id)) {
            return redirect()->to('/warehouse/chemical-warehouses')->with('error', 'Gudang kimia tidak ditemukan.');
        }

        $data = $this->validatedWarehouse($id);
        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data['code'] = strtoupper($data['code']);
        if (! $this->warehouses->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $this->warehouses->errors());
        }

        return redirect()->to('/warehouse/chemical-warehouses')->with('success', 'Gudang kimia berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (! $this->warehouses->find($id)) {
            return redirect()->to('/warehouse/chemical-warehouses')->with('error', 'Gudang kimia tidak ditemukan.');
        }

        $hasStock = $this->warehouses->db->table('chemical_warehouse_stocks')
            ->where('warehouse_id', $id)
            ->countAllResults() > 0;
        $hasMovements = $this->warehouses->db->table('chemical_stock_movements')
            ->where('warehouse_id', $id)
            ->countAllResults() > 0;
        $hasPeriodData = $this->warehouses->db->table('chemical_warehouse_periods')
            ->where('warehouse_id', $id)
            ->countAllResults() > 0;
        if ($hasStock || $hasMovements || $hasPeriodData) {
            return redirect()->to('/warehouse/chemical-warehouses')->with(
                'error',
                'Gudang yang sudah memiliki stok atau riwayat transaksi tidak dapat dihapus. Ubah statusnya menjadi nonaktif.'
            );
        }

        if (! $this->warehouses->delete($id)) {
            return redirect()->to('/warehouse/chemical-warehouses')->with('error', 'Gudang kimia gagal dihapus.');
        }

        return redirect()->to('/warehouse/chemical-warehouses')->with('success', 'Gudang kimia berhasil dihapus.');
    }

    public function stock(int $warehouseId)
    {
        $warehouse = $this->warehouses->find($warehouseId);
        if (! $warehouse) {
            return redirect()->to('/warehouse/chemical-warehouses')->with('error', 'Gudang kimia tidak ditemukan.');
        }

        $context = $this->periodContext->get();
        $openingEditable = false;
        $openingStock = null;
        $openingInitialData = [];
        $transactionChemicals = [];
        $stockSummary = [
            'chemical_count' => 0,
            'opening_available' => 0,
            'opening_on_hand' => 0,
            'incoming' => 0,
            'outgoing' => 0,
            'ending_available' => 0,
            'ending_on_hand' => 0,
        ];
        $transactionDateDefault = date('Y-m-d');
        if ($context['mode'] === 'period' && $context['selected'] !== null) {
            $this->ensurePeriodBalances($warehouseId, $context['selected']);
            $periodId = (int) $context['selected']['id'];
            $transactionChemicals = $this->warehouses->db->query(
                'SELECT c.id, c.part_no, c.trade_name, c.usage_tags, '
                . '(s.quantity - s.allocated_quantity) AS available_quantity, s.unit '
                . 'FROM chemical_warehouse_period_stocks s '
                . 'INNER JOIN chemicals c ON c.id = s.chemical_id '
                . 'WHERE s.warehouse_id = ? AND s.period_id = ? AND s.opening_quantity > 0 '
                . 'ORDER BY c.trade_name ASC',
                [$warehouseId, $periodId]
            )->getResultArray();
            $summaryRow = $this->warehouses->db->query(
                'SELECT COUNT(DISTINCT s.chemical_id) AS chemical_count, '
                . 'COALESCE(SUM(s.opening_available_quantity * COALESCE(cv.kg_factor, 1)), 0) AS opening_available, '
                . 'COALESCE(SUM(s.opening_quantity * COALESCE(cv.kg_factor, 1)), 0) AS opening_on_hand, '
                . 'COALESCE(SUM((SELECT COALESCE(SUM(m.quantity), 0) FROM chemical_stock_movements m '
                . 'WHERE m.warehouse_id = s.warehouse_id AND m.period_id = s.period_id AND m.chemical_id = s.chemical_id '
                . "AND m.movement_type IN ('in', 'external_in', 'transfer_in', 'adjust_in', 'big_warehouse_in')) * COALESCE(cv.kg_factor, 1)), 0) AS incoming, "
                . 'COALESCE(SUM((SELECT COALESCE(SUM(m.quantity), 0) FROM chemical_stock_movements m '
                . 'WHERE m.warehouse_id = s.warehouse_id AND m.period_id = s.period_id AND m.chemical_id = s.chemical_id '
                . "AND m.movement_type IN ('out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return')) * COALESCE(cv.kg_factor, 1)), 0) AS outgoing, "
                . 'COALESCE(SUM((s.quantity - s.allocated_quantity) * COALESCE(cv.kg_factor, 1)), 0) AS ending_available, '
                . 'COALESCE(SUM(s.quantity * COALESCE(cv.kg_factor, 1)), 0) AS ending_on_hand '
                . 'FROM chemical_warehouse_period_stocks s '
                . 'LEFT JOIN chemical_unit_conversions cv ON cv.unit = s.unit '
                . 'WHERE s.warehouse_id = ? AND s.period_id = ?',
                [$warehouseId, $periodId]
            )->getRowArray();
            if ($summaryRow === null) {
                throw new \RuntimeException('Ringkasan saldo gudang tidak dapat dihitung.');
            }
            $stockSummary = $summaryRow;
            if ($transactionDateDefault < $context['selected']['start_date']
                || $transactionDateDefault > $context['selected']['end_date']) {
                $transactionDateDefault = $context['selected']['start_date'];
            }
            $periodWarehouse = $this->warehouses->db->table('chemical_warehouse_periods')
                ->where('warehouse_id', $warehouseId)
                ->where('period_id', (int) $context['selected']['id'])
                ->get()
                ->getRowArray();
            $openingEditable = $periodWarehouse !== null && $periodWarehouse['source_period_id'] === null;
            if ($openingEditable) {
                $openingStock = $this->warehouses->db->table('chemical_warehouse_period_stocks')
                    ->where('warehouse_id', $warehouseId)
                    ->where('period_id', (int) $context['selected']['id'])
                    ->get()
                    ->getResultArray();
                $openingStock = array_column($openingStock, null, 'chemical_id');
                foreach ($openingStock as $chemicalId => $stock) {
                    $openingInitialData[(string) $chemicalId] = [
                        'available' => $this->quantityFromMilli(
                            $this->quantityInMilli((string) $stock['quantity'])
                            - $this->quantityInMilli((string) $stock['allocated_quantity'])
                        ),
                        'unit' => (string) $stock['unit'],
                    ];
                }
                if ($this->request->getGet('reopen_form') === 'opening') {
                    $openingInitialData = [];
                }
            }
        }

        $unitOptions = ['KG', 'G', 'L', 'ML', 'PCS', 'UNIT'];
        foreach (['chemical_warehouse_stocks', 'chemical_warehouse_period_stocks'] as $stockTable) {
            $units = $this->warehouses->db->table($stockTable)
                ->distinct()
                ->select('unit')
                ->orderBy('unit', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($units as $row) {
                $unit = strtoupper(trim((string) $row['unit']));
                if ($unit !== '') {
                    $unitOptions[] = $unit;
                }
            }
        }
        $unitOptions = array_values(array_unique($unitOptions));
        sort($unitOptions, SORT_NATURAL | SORT_FLAG_CASE);

        // Load config untuk expired date threshold
        $warehouseConfig = config('ChemicalWarehouse');

        return $this->render('Modules\Warehouse\Views\chemical_warehouse_stock', [
            'title'           => 'Stok Gudang Kimia',
            'warehouse'       => $warehouse,
            'chemicals'       => $this->chemicals->select('id, part_no, trade_name, usage_tags')->orderBy('trade_name')->findAll(),
            'transactionChemicals' => $transactionChemicals,
            'otherWarehouses' => $this->warehouses->where('status', 'active')->where('id !=', $warehouseId)->orderBy('name')->findAll(),
            'unitOptions'     => $unitOptions,
            'periodContext'   => $context,
            'openingEditable' => $openingEditable,
            'openingStock'    => $openingStock,
            'openingInitialData' => $openingInitialData,
            'stockSummary'    => $stockSummary,
            'transactionDateDefault' => $transactionDateDefault,
            'defaultExpiryMonths' => $warehouseConfig->defaultExpiryMonths,
            'reopenForm'      => in_array($this->request->getGet('reopen_form'), ['movement', 'opening'], true)
                && ($this->request->getGet('reopen_form') !== 'opening' || $openingEditable)
                ? $this->request->getGet('reopen_form')
                : '',
        ]);
    }

    public function stockDatatable(int $warehouseId)
    {
        if (! $this->warehouses->find($warehouseId)) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'Gudang kimia tidak ditemukan.']);
        }

        $draw = max(0, (int) $this->request->getPost('draw'));
        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $searchData = $this->request->getPost('search');
        $search = is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '';
        $order = $this->request->getPost('order');
        $orderColumn = (int) ($order[0]['column'] ?? 1);
        $orderDirection = strtolower((string) ($order[0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $context = $this->periodContext->get();
        if ($context['mode'] !== 'period' || $context['selected'] === null) {
            return $this->response->setJSON([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }
        $periodId = (int) $context['selected']['id'];
        $orderColumns = [
            1 => 'chemicals.part_no',
            2 => 'chemicals.trade_name',
            3 => 'chemical_warehouse_period_stocks.unit',
            4 => 'chemical_warehouse_period_stocks.opening_available_quantity',
            5 => 'chemical_warehouse_period_stocks.opening_quantity',
            6 => 'total_incoming',
            7 => 'total_outgoing',
            8 => 'available_quantity',
            9 => 'on_hand_quantity',
        ];
        $orderBy = $orderColumns[$orderColumn] ?? 'chemicals.trade_name';
        $db = $this->warehouses->db;
        $builder = $db->table('chemical_warehouse_period_stocks')
            ->join('chemicals', 'chemicals.id = chemical_warehouse_period_stocks.chemical_id')
            ->where('chemical_warehouse_period_stocks.warehouse_id', $warehouseId)
            ->where('chemical_warehouse_period_stocks.period_id', $periodId);
        $totalRecords = (clone $builder)->countAllResults();
        if ($search !== '') {
            $builder->groupStart()
                ->like('chemicals.part_no', $search)
                ->orLike('chemicals.trade_name', $search)
                ->orLike('chemical_warehouse_period_stocks.unit', $search)
                ->groupEnd();
        }
        $filteredRecords = (clone $builder)->countAllResults();
        $builder->select(
            'chemical_warehouse_period_stocks.chemical_id, chemicals.part_no, chemicals.trade_name, '
            . 'chemical_warehouse_period_stocks.opening_quantity, chemical_warehouse_period_stocks.opening_available_quantity, '
            . '(chemical_warehouse_period_stocks.quantity - chemical_warehouse_period_stocks.allocated_quantity) AS available_quantity, '
            . 'chemical_warehouse_period_stocks.allocated_quantity, chemical_warehouse_period_stocks.quantity AS on_hand_quantity, '
            . 'chemical_warehouse_period_stocks.unit, '
            . '(SELECT COALESCE(SUM(m.quantity), 0) FROM chemical_stock_movements m '
            . 'WHERE m.warehouse_id = ' . (int) $warehouseId
            . ' AND m.period_id = ' . $periodId
            . ' AND m.chemical_id = chemical_warehouse_period_stocks.chemical_id '
            . "AND m.movement_type IN ('in', 'external_in', 'transfer_in', 'adjust_in', 'big_warehouse_in')) AS total_incoming, "
            . '(SELECT COALESCE(SUM(m.quantity), 0) FROM chemical_stock_movements m '
            . 'WHERE m.warehouse_id = ' . (int) $warehouseId
            . ' AND m.period_id = ' . $periodId
            . ' AND m.chemical_id = chemical_warehouse_period_stocks.chemical_id '
            . "AND m.movement_type IN ('out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return')) AS total_outgoing",
            false
        )
            ->orderBy($orderBy, $orderDirection);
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

    public function movementDatatable(int $warehouseId)
    {
        if (! $this->warehouses->find($warehouseId)) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'Gudang kimia tidak ditemukan.']);
        }

        $draw = max(0, (int) $this->request->getPost('draw'));
        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $searchData = $this->request->getPost('search');
        $search = is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '';
        $db = $this->warehouses->db;
        $builder = $db->table('chemical_stock_movements')
            ->join('chemicals', 'chemicals.id = chemical_stock_movements.chemical_id')
            ->where('chemical_stock_movements.warehouse_id', $warehouseId);
        $context = $this->periodContext->get();
        if ($context['mode'] !== 'period' || $context['selected'] === null) {
            return $this->response->setJSON([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
            ]);
        }
        $builder->where('chemical_stock_movements.period_id', (int) $context['selected']['id']);
        $totalRecords = (clone $builder)->countAllResults();
        if ($search !== '') {
            $builder->groupStart()
                ->like('chemicals.part_no', $search)
                ->orLike('chemicals.trade_name', $search)
                ->orLike('chemical_stock_movements.reference', $search)
                ->orLike('chemical_stock_movements.note', $search)
                ->orLike('chemical_stock_movements.movement_type', $search)
                ->groupEnd();
        }
        $filteredRecords = (clone $builder)->countAllResults();
        $builder->select(
            'chemical_stock_movements.id, chemicals.part_no, chemicals.trade_name, chemical_stock_movements.movement_type, '
            . 'chemical_stock_movements.movement_purpose, chemical_stock_movements.counterpart_warehouse_id, '
            . 'counterpart.name AS counterpart_warehouse_name, chemical_stock_movements.quantity, chemical_stock_movements.unit, '
            . 'chemical_stock_movements.reference, chemical_stock_movements.note, chemical_stock_movements.created_at'
        )
            ->join('chemical_warehouses AS counterpart', 'counterpart.id = chemical_stock_movements.counterpart_warehouse_id', 'left')
            ->orderBy('chemical_stock_movements.created_at', 'DESC')
            ->orderBy('chemical_stock_movements.id', 'DESC');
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

    public function recordMovement(int $warehouseId)
    {
        $warehouse = $this->warehouses->find($warehouseId);
        if (! $warehouse) {
            return redirect()->to('/warehouse/chemical-warehouses')->with('error', 'Gudang kimia tidak ditemukan.');
        }
        if ($warehouse['status'] !== 'active') {
            return redirect()->to('/warehouse/chemical-warehouses/' . $warehouseId . '/stock')->with(
                'error',
                'Transaksi stok tidak dapat dicatat pada gudang nonaktif.'
            );
        }

        $movementType = $this->postString('movement_type');
        $reference = trim($this->postString('reference'));
        $note = trim($this->postString('note'));
        $transactionDate = trim($this->postString('transaction_date'));
        $movementPurpose = $this->postString('movement_purpose');
        $counterpartWarehouseId = filter_var($this->request->getPost('counterpart_warehouse_id'), FILTER_VALIDATE_INT);
        $postedItems = $this->request->getPost('items');
        $redirect = '/warehouse/chemical-warehouses/' . $warehouseId . '/stock';
        $items = [];
        $chemicalIds = [];
        if (is_array($postedItems)) {
            foreach ($postedItems as $item) {
                if (! is_array($item)) {
                    return redirect()->to($redirect)->withInput()->with('error', 'Baris transaksi stok tidak valid.');
                }
                $chemicalIdInput = $item['chemical_id'] ?? null;
                if (! is_string($chemicalIdInput) && ! is_int($chemicalIdInput)) {
                    return redirect()->to($redirect)->withInput()->with('error', 'Pilih bahan kimia pada setiap baris transaksi.');
                }
                $chemicalId = filter_var($chemicalIdInput, FILTER_VALIDATE_INT);
                $quantity = trim(is_string($item['quantity'] ?? null) ? $item['quantity'] : '');
                
                // Validasi: jika chemical dipilih, quantity wajib diisi
                if ($chemicalId !== false && $chemicalId >= 1 && $quantity === '') {
                    return redirect()->to($redirect)->withInput()->with('error', 'Jumlah wajib diisi untuk setiap bahan kimia yang dipilih.');
                }
                
                // Normalisasi format desimal Indonesia (1.234,56 atau 1234,56)
                if (str_contains($quantity, ',')) {
                    // Validasi format: hanya terima format yang valid (angka dengan titik ribuan opsional dan koma desimal)
                    if (preg_match('/^(?:\d+|\d{1,3}(?:\.\d{3})+),\d{1,3}$/', $quantity) !== 1) {
                        return redirect()->to($redirect)->withInput()->with('error', 'Format jumlah tidak valid. Gunakan format angka yang benar (contoh: 10 atau 10,5 atau 10.500,25).');
                    }
                    $quantity = str_replace(',', '.', str_replace('.', '', $quantity));
                } elseif (str_contains($quantity, '.')) {
                    // Jika ada titik tanpa koma, bisa jadi format ribuan (1.234) atau desimal English (1.234)
                    // Jika pola ribuan (1.234 atau 1.234.567), konversi ke integer
                    if (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $quantity)) {
                        $quantity = str_replace('.', '', $quantity);
                    }
                    // Jika bukan pola ribuan, asumsikan sudah format desimal yang benar
                }
                
                $unit = strtoupper(trim(is_string($item['unit'] ?? null) ? $item['unit'] : ''));
                $usageCategory = trim(is_string($item['usage_category'] ?? null) ? $item['usage_category'] : '');
                $expiredDate = trim(is_string($item['expired_date'] ?? null) ? $item['expired_date'] : '');
                $batchNumber = trim(is_string($item['batch_number'] ?? null) ? $item['batch_number'] : '');
                
                // Validasi kategori (wajib diisi)
                if ($usageCategory === '') {
                    return redirect()->to($redirect)->withInput()->with('error', 'Kategori penggunaan wajib dipilih pada setiap baris.');
                }
                
                // Validasi expired date (optional, tapi jika diisi harus format YYYY-MM-DD yang valid)
                if ($expiredDate !== '' && ! $this->isValidDate($expiredDate)) {
                    return redirect()->to($redirect)->withInput()->with('error', 'Format tanggal kadaluwarsa tidak valid. Gunakan format YYYY-MM-DD.');
                }
                
                if (
                    $chemicalId === false || $chemicalId < 1
                    || preg_match('/^\d{1,15}(?:\.\d{1,3})?$/', $quantity) !== 1
                    || (float) $quantity <= 0
                    || mb_strlen($unit) < 1 || mb_strlen($unit) > 20
                    || mb_strlen($usageCategory) > 100
                    || mb_strlen($batchNumber) > 100
                ) {
                    return redirect()->to($redirect)->withInput()->with('error', 'Isi bahan kimia, jumlah (harus > 0 dengan maksimal 3 desimal), satuan, dan kategori dengan benar pada setiap baris.');
                }
                if (isset($chemicalIds[$chemicalId])) {
                    return redirect()->to($redirect)->withInput()->with('error', 'Bahan kimia tidak boleh dicatat lebih dari sekali dalam satu batch.');
                }
                $chemicalIds[$chemicalId] = true;
                $items[] = [
                    'chemical_id'    => $chemicalId,
                    'quantity'       => $quantity,
                    'unit'           => $unit,
                    'usage_category' => $usageCategory,
                    'expired_date'   => $expiredDate !== '' ? $expiredDate : null,
                    'batch_number'   => $batchNumber !== '' ? $batchNumber : null,
                ];
            }
        }
        $supportedTypes = [
            'in', 'out', 'external_in', 'external_out', 'transfer_in', 'transfer_out',
            'big_warehouse_in', 'big_warehouse_return',
            'allocate', 'release', 'adjust_in', 'adjust_out',
        ];

        if ($items === [] || count($items) > 100
            || ! in_array($movementType, $supportedTypes, true)
            || ! $this->isValidDate($transactionDate)
            || mb_strlen($reference) > 100 || mb_strlen($note) > 2000) {
            return redirect()->to($redirect)->withInput()->with('error', 'Isi jenis, tanggal transaksi, dan setidaknya satu baris kimia dengan benar (maksimal 100 baris).');
        }
        if (in_array($movementType, ['external_in', 'external_out', 'adjust_in', 'adjust_out'], true)
            && ($movementPurpose === '' || mb_strlen($movementPurpose) > 100)) {
            return redirect()->to($redirect)->withInput()->with('error', 'Isi tujuan eksternal atau alasan adjustment (maksimal 100 karakter).');
        }
        if (in_array($movementType, ['external_in', 'external_out'], true) && $reference === '') {
            return redirect()->to($redirect)->withInput()->with('error', 'Referensi pihak luar atau dokumen wajib diisi untuk transaksi eksternal.');
        }
        if (in_array($movementType, ['transfer_in', 'transfer_out'], true)
            && ($counterpartWarehouseId === false || $counterpartWarehouseId < 1 || $counterpartWarehouseId === $warehouseId)) {
            return redirect()->to($redirect)->withInput()->with('error', 'Pilih gudang lain sebagai pasangan transfer.');
        }
        if (in_array($movementType, ['allocate', 'release'], true) && $reference === '') {
            return redirect()->to($redirect)->withInput()->with('error', 'Referensi resep atau dokumen wajib diisi untuk alokasi dan pengembaliannya.');
        }
        foreach ($items as $item) {
            if (! $this->chemicals->find((int) $item['chemical_id'])) {
                return redirect()->to($redirect)->with('error', 'Salah satu bahan kimia tidak ditemukan.');
            }
        }

        $counterpartWarehouse = null;
        if (in_array($movementType, ['transfer_in', 'transfer_out'], true)) {
            $counterpartWarehouse = $this->warehouses->find((int) $counterpartWarehouseId);
            if ($counterpartWarehouse === null || $counterpartWarehouse['status'] !== 'active') {
                return redirect()->to($redirect)->with('error', 'Gudang pasangan transfer tidak ditemukan atau nonaktif.');
            }
        }

        try {
            $period = $this->periodContext->requireWritablePeriod($transactionDate);
        } catch (DomainException $exception) {
            return redirect()->to($redirect)->with('error', $exception->getMessage());
        }

        // Validasi pre-check stok mencukupi untuk transaksi keluar
        $outgoingMovementTypes = ['out', 'external_out', 'adjust_out', 'big_warehouse_return', 'transfer_out'];
        if (in_array($movementType, $outgoingMovementTypes, true)) {
            $validationError = $this->validateOutgoingStockSufficiency($warehouseId, (int) $period['id'], $items, $counterpartWarehouse, $movementType);
            if ($validationError !== null) {
                return redirect()->to($redirect)->withInput()->with('error', $validationError);
            }
        }

        $db = $this->warehouses->db;
        $transactionStarted = false;
        try {
            $this->ensurePeriodBalances($warehouseId, $period);
            if ($counterpartWarehouse !== null) {
                $this->ensurePeriodBalances((int) $counterpartWarehouse['id'], $period);
            }

            $db->transBegin();
            $transactionStarted = true;
            $now = date('Y-m-d H:i:s');
            $warehouseIds = [$warehouseId];
            if ($counterpartWarehouse !== null) {
                $warehouseIds[] = (int) $counterpartWarehouse['id'];
            }
            sort($warehouseIds, SORT_NUMERIC);
            $batchGroupId = count($items) > 1 || in_array($movementType, ['transfer_in', 'transfer_out'], true)
                ? bin2hex(random_bytes(16))
                : null;

            foreach ($items as $item) {
                $chemicalId = (int) $item['chemical_id'];
                $quantity = (string) $item['quantity'];
                $unit = (string) $item['unit'];
                $usageCategory = (string) $item['usage_category'];
                $expiredDate = $item['expired_date'];
                $batchNumber = $item['batch_number'];

            foreach ($warehouseIds as $stockWarehouseId) {
                $db->table('chemical_warehouse_period_stocks')->ignore()->insert([
                    'warehouse_id'               => $stockWarehouseId,
                    'period_id'                  => (int) $period['id'],
                    'chemical_id'                => $chemicalId,
                    'opening_quantity'           => 0,
                    'opening_allocated_quantity' => 0,
                    'quantity'                   => 0,
                    'allocated_quantity'         => 0,
                    'unit'                       => $unit,
                    'created_at'                 => $now,
                    'updated_at'                 => $now,
                ]);
            }

            $stocks = [];
            foreach ($warehouseIds as $stockWarehouseId) {
                $stocks[$stockWarehouseId] = $db->query(
                    'SELECT quantity, allocated_quantity, unit FROM chemical_warehouse_period_stocks WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? FOR UPDATE',
                    [$stockWarehouseId, (int) $period['id'], $chemicalId]
                )->getRowArray();
            }

            foreach ($stocks as $stock) {
                if ($stock === null || strtoupper((string) $stock['unit']) !== $unit) {
                    throw new DomainException($stock === null
                        ? 'Saldo stok bahan kimia belum tersedia.'
                        : 'Satuan harus sama dengan satuan stok yang sudah digunakan (' . $stock['unit'] . ').');
                }
            }

            $movementGroupId = $batchGroupId;
            if (in_array($movementType, ['transfer_in', 'transfer_out'], true)) {
                $sourceWarehouseId = $movementType === 'transfer_out' ? $warehouseId : (int) $counterpartWarehouse['id'];
                $destinationWarehouseId = $movementType === 'transfer_out' ? (int) $counterpartWarehouse['id'] : $warehouseId;
                $sourceStock = $stocks[$sourceWarehouseId];
                if ($this->quantityInMilli((string) $sourceStock['quantity'])
                    - $this->quantityInMilli((string) $sourceStock['allocated_quantity'])
                    < $this->quantityInMilli($quantity)) {
                    throw new DomainException('Available di gudang asal tidak mencukupi untuk transfer.');
                }
                $db->query(
                    'UPDATE chemical_warehouse_period_stocks SET quantity = quantity - ?, updated_at = ? WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity - allocated_quantity >= ?',
                    [$quantity, $now, $sourceWarehouseId, (int) $period['id'], $chemicalId, $unit, $quantity]
                );
                if ($db->affectedRows() !== 1) {
                    throw new DomainException('Available di gudang asal tidak mencukupi untuk transfer.');
                }
                $db->table('chemical_warehouse_period_stocks')
                    ->where('warehouse_id', $destinationWarehouseId)
                    ->where('period_id', (int) $period['id'])
                    ->where('chemical_id', $chemicalId)
                    ->where('unit', $unit)
                    ->set('quantity', 'quantity + ' . $db->escape($quantity), false)
                    ->update(['updated_at' => $now]);
                if ($db->affectedRows() !== 1) {
                    throw new \RuntimeException('Saldo gudang tujuan gagal diperbarui.');
                }

                $this->insertMovement($warehouseId, $period, $chemicalId, 'transfer_out', $quantity, $unit, $reference, $note, null, (int) $counterpartWarehouse['id'], $movementGroupId, $transactionDate, $usageCategory, $expiredDate, $batchNumber);
                $this->insertMovement((int) $counterpartWarehouse['id'], $period, $chemicalId, 'transfer_in', $quantity, $unit, $reference, $note, null, $warehouseId, $movementGroupId, $transactionDate, $usageCategory, $expiredDate, $batchNumber);
            } else {
                $stock = $stocks[$warehouseId];
                $currentQuantity = $this->quantityInMilli((string) $stock['quantity']);
                $allocatedQuantity = $this->quantityInMilli((string) $stock['allocated_quantity']);
                $quantityNumber = $this->quantityInMilli($quantity);
                $updateSql = null;
                $updateBindings = [];
                if (in_array($movementType, ['in', 'external_in', 'adjust_in', 'big_warehouse_in'], true)) {
                    $updateSql = 'UPDATE chemical_warehouse_period_stocks SET quantity = quantity + ?, updated_at = ? WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ?';
                    $updateBindings = [$quantity, $now, $warehouseId, (int) $period['id'], $chemicalId, $unit];
                } elseif (in_array($movementType, ['out', 'external_out', 'adjust_out', 'big_warehouse_return'], true)) {
                    if ($currentQuantity - $allocatedQuantity < $quantityNumber) {
                        throw new DomainException('Available tidak mencukupi. Stok yang dialokasikan tidak dapat dipakai atau dikeluarkan.');
                    }
                    $updateSql = 'UPDATE chemical_warehouse_period_stocks SET quantity = quantity - ?, updated_at = ? WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity - allocated_quantity >= ?';
                    $updateBindings = [$quantity, $now, $warehouseId, (int) $period['id'], $chemicalId, $unit, $quantity];
                } elseif ($movementType === 'allocate') {
                    if ($currentQuantity - $allocatedQuantity < $quantityNumber) {
                        throw new DomainException('Available tidak mencukupi untuk dialokasikan.');
                    }
                    $allocation = $db->query(
                        'SELECT id, quantity, unit FROM chemical_warehouse_period_allocations WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND formulation_reference = ? FOR UPDATE',
                        [$warehouseId, (int) $period['id'], $chemicalId, $reference]
                    )->getRowArray();
                    if ($allocation !== null && strtoupper((string) $allocation['unit']) !== $unit) {
                        throw new DomainException('Satuan allocated harus sama dengan satuan stok bahan kimia.');
                    }
                    if ($allocation === null) {
                        $db->table('chemical_warehouse_period_allocations')->insert([
                            'warehouse_id'          => $warehouseId,
                            'period_id'             => (int) $period['id'],
                            'chemical_id'           => $chemicalId,
                            'formulation_reference'=> $reference,
                            'opening_quantity'      => 0,
                            'quantity'              => $quantity,
                            'unit'                  => $unit,
                            'created_at'            => $now,
                            'updated_at'            => $now,
                        ]);
                    } else {
                        $db->query(
                            'UPDATE chemical_warehouse_period_allocations SET quantity = quantity + ?, updated_at = ? WHERE id = ?',
                            [$quantity, $now, (int) $allocation['id']]
                        );
                    }
                    $updateSql = 'UPDATE chemical_warehouse_period_stocks SET allocated_quantity = allocated_quantity + ?, updated_at = ? WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity - allocated_quantity >= ?';
                    $updateBindings = [$quantity, $now, $warehouseId, (int) $period['id'], $chemicalId, $unit, $quantity];
                } elseif ($movementType === 'release') {
                    $allocation = $db->query(
                        'SELECT id, quantity, unit FROM chemical_warehouse_period_allocations WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND formulation_reference = ? FOR UPDATE',
                        [$warehouseId, (int) $period['id'], $chemicalId, $reference]
                    )->getRowArray();
                    if ($allocatedQuantity < $quantityNumber
                        || $allocation === null
                        || $this->quantityInMilli((string) $allocation['quantity']) < $quantityNumber
                        || strtoupper((string) ($allocation['unit'] ?? '')) !== $unit) {
                        throw new DomainException('Jumlah yang dilepas melebihi allocated pada referensi resep/dokumen ini.');
                    }
                    $db->query(
                        'UPDATE chemical_warehouse_period_allocations SET quantity = quantity - ?, updated_at = ? WHERE id = ? AND quantity >= ?',
                        [$quantity, $now, (int) $allocation['id'], $quantity]
                    );
                    if ($db->affectedRows() !== 1) {
                        throw new DomainException('Jumlah yang dilepas melebihi allocated pada referensi resep/dokumen ini.');
                    }
                    $updateSql = 'UPDATE chemical_warehouse_period_stocks SET allocated_quantity = allocated_quantity - ?, updated_at = ? WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND allocated_quantity >= ?';
                    $updateBindings = [$quantity, $now, $warehouseId, (int) $period['id'], $chemicalId, $unit, $quantity];
                }
                if ($updateSql === null) {
                    throw new \RuntimeException('Jenis transaksi stok tidak memiliki aturan saldo.');
                }
                $db->query($updateSql, $updateBindings);
                if ($db->affectedRows() !== 1) {
                    throw new DomainException('Saldo stok berubah atau tidak mencukupi saat transaksi diproses.');
                }

                $this->insertMovement(
                    $warehouseId,
                    $period,
                    $chemicalId,
                    $movementType,
                    $quantity,
                    $unit,
                    $reference,
                    $note,
                    in_array($movementType, ['external_in', 'external_out', 'adjust_in', 'adjust_out'], true) ? $movementPurpose : null,
                    null,
                    $batchGroupId,
                    $transactionDate,
                    (string) $item['usage_category'],
                    $item['expired_date'],
                    $item['batch_number']
                );
            }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak transaksi stok.');
            }
            $db->transCommit();
        } catch (DomainException $exception) {
            if ($transactionStarted) {
                $db->transRollback();
            }

            return redirect()->to($redirect)->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $db->transRollback();
            }
            log_message('error', 'Chemical stock movement failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Transaksi stok gagal disimpan. Periksa stok dan coba kembali.');
        }

        $reopenForm = $this->request->getPost('reopen_form') === '1' ? '?reopen_form=movement' : '';

        return redirect()->to($redirect . $reopenForm)->with('success', 'Transaksi stok berhasil dicatat.');
    }

    public function saveOpeningBalance(int $warehouseId)
    {
        $warehouse = $this->warehouses->find($warehouseId);
        $redirect = '/warehouse/chemical-warehouses/' . $warehouseId . '/stock';
        if (! $warehouse) {
            return redirect()->to('/warehouse/chemical-warehouses')->with('error', 'Gudang kimia tidak ditemukan.');
        }
        if ($warehouse['status'] !== 'active') {
            return redirect()->to($redirect)->with('error', 'Saldo awal tidak dapat dicatat pada gudang nonaktif.');
        }

        $context = $this->periodContext->get();
        if ($context['mode'] !== 'period' || $context['selected'] === null) {
            return redirect()->to($redirect)->with('error', 'Pilih satu periode akuntansi sebelum mencatat saldo awal.');
        }
        $period = $context['selected'];
        try {
            $this->periodContext->requireWritablePeriod((string) $period['start_date']);
            $this->ensurePeriodBalances($warehouseId, $period);
        } catch (DomainException $exception) {
            return redirect()->to($redirect)->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Chemical period balance initialization failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Saldo awal belum dapat disiapkan. Periksa konfigurasi periode dan coba kembali.');
        }

        $chemicalId = filter_var($this->request->getPost('chemical_id'), FILTER_VALIDATE_INT);
        $availableQuantity = trim($this->postString('quantity'));
        $unit = strtoupper(trim($this->postString('unit')));
        if ($chemicalId === false || $chemicalId < 1
            || preg_match('/^\d{1,15}(?:\.\d{1,3})?$/', $availableQuantity) !== 1
            || mb_strlen($unit) < 1 || mb_strlen($unit) > 20) {
            return redirect()->to($redirect)->withInput()->with('error', 'Isi bahan kimia, saldo Available, dan satuan dengan benar.');
        }
        $availableMilli = $this->quantityInMilli($availableQuantity);
        if (! $this->chemicals->find($chemicalId)) {
            return redirect()->to($redirect)->with('error', 'Bahan kimia tidak ditemukan.');
        }

        $db = $this->warehouses->db;
        $transactionStarted = false;
        try {
            $db->transBegin();
            $transactionStarted = true;
            $periodWarehouse = $db->table('chemical_warehouse_periods')
                ->where('warehouse_id', $warehouseId)
                ->where('period_id', (int) $period['id'])
                ->get()
                ->getRowArray();
            if ($periodWarehouse === null || $periodWarehouse['source_period_id'] !== null) {
                $db->transRollback();
                return redirect()->to($redirect)->with(
                    'error',
                    'Saldo awal periode ini berasal otomatis dari saldo akhir periode sebelumnya dan tidak dapat diubah.'
                );
            }

            $periods = (new AccountingPeriodModel())->orderBy('start_date', 'ASC')->findAll();
            $selectedIndex = null;
            foreach ($periods as $index => $candidatePeriod) {
                if ((int) $candidatePeriod['id'] === (int) $period['id']) {
                    $selectedIndex = $index;
                    break;
                }
            }
            $futurePeriods = $selectedIndex === null ? [] : array_slice($periods, $selectedIndex + 1);
            $futurePeriodIds = array_map(static fn (array $futurePeriod): int => (int) $futurePeriod['id'], $futurePeriods);
            $futureHeaders = [];
            if ($futurePeriodIds !== []) {
                $futureHeaders = $db->table('chemical_warehouse_periods')
                    ->where('warehouse_id', $warehouseId)
                    ->whereIn('period_id', $futurePeriodIds)
                    ->get()
                    ->getResultArray();
            }

            $hasMovements = $db->table('chemical_stock_movements')
                ->where('warehouse_id', $warehouseId)
                ->where('period_id', (int) $period['id'])
                ->where('chemical_id', $chemicalId)
                ->whereNotIn('movement_type', ['opening', 'opening_allocate'])
                ->countAllResults() > 0;
            if ($hasMovements) {
                $db->transRollback();
                return redirect()->to($redirect)->with(
                    'error',
                    'Saldo awal bahan kimia tidak dapat diubah setelah transaksi stok periode tersebut dicatat.'
                );
            }
            $initializedFuturePeriodIds = array_map(
                static fn (array $header): int => (int) $header['period_id'],
                $futureHeaders
            );
            if ($initializedFuturePeriodIds !== []) {
                $hasFutureMovements = $db->table('chemical_stock_movements')
                    ->where('warehouse_id', $warehouseId)
                    ->whereIn('period_id', $initializedFuturePeriodIds)
                    ->where('chemical_id', $chemicalId)
                    ->whereNotIn('movement_type', ['opening', 'opening_allocate'])
                    ->countAllResults() > 0;
                if ($hasFutureMovements) {
                    $db->transRollback();
                    return redirect()->to($redirect)->with(
                        'error',
                        'Saldo awal tidak dapat diubah karena bahan kimia ini sudah memiliki transaksi pada periode berikutnya.'
                    );
                }
            }

            $stock = $db->query(
                'SELECT id, allocated_quantity, unit FROM chemical_warehouse_period_stocks WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? FOR UPDATE',
                [$warehouseId, (int) $period['id'], $chemicalId]
            )->getRowArray();
            $allocatedMilli = $stock === null
                ? 0
                : $this->quantityInMilli((string) $stock['allocated_quantity']);
            if ($allocatedMilli > 0 && strtoupper((string) $stock['unit']) !== $unit) {
                $db->transRollback();
                return redirect()->to($redirect)->with(
                    'error',
                    'Satuan tidak dapat diubah karena stok allocated sudah tercatat.'
                );
            }
            $allocations = [];
            if ($stock !== null) {
                $allocationRows = $db->table('chemical_warehouse_period_allocations')
                    ->where('warehouse_id', $warehouseId)
                    ->where('period_id', (int) $period['id'])
                    ->where('chemical_id', $chemicalId)
                    ->where('quantity >', 0)
                    ->get()
                    ->getResultArray();
                foreach ($allocationRows as $allocation) {
                    $allocations[(string) $allocation['formulation_reference']] = (string) $allocation['quantity'];
                }
            }
            if ($allocatedMilli > 999999999999999999 - $availableMilli) {
                $db->transRollback();
                return redirect()->to($redirect)->withInput()->with('error', 'Total saldo On Hand melebihi batas nilai yang dapat disimpan.');
            }
            $onHandQuantity = $this->quantityFromMilli($availableMilli + $allocatedMilli);
            $allocatedQuantity = $this->quantityFromMilli($allocatedMilli);
            $now = date('Y-m-d H:i:s');
            $stockData = [
                'opening_quantity'           => $onHandQuantity,
                'opening_available_quantity' => $availableQuantity,
                'opening_allocated_quantity' => $allocatedQuantity,
                'quantity'                   => $onHandQuantity,
                'allocated_quantity'         => $allocatedQuantity,
                'unit'                       => $unit,
                'updated_at'                 => $now,
            ];
            if ($stock === null) {
                $db->table('chemical_warehouse_period_stocks')->insert($stockData + [
                    'warehouse_id' => $warehouseId,
                    'period_id'    => (int) $period['id'],
                    'chemical_id'  => $chemicalId,
                    'created_at'   => $now,
                ]);
            } else {
                $db->table('chemical_warehouse_period_stocks')
                    ->where('id', (int) $stock['id'])
                    ->update($stockData);
            }
            $this->upsertOpeningMovement(
                $warehouseId,
                $period,
                $chemicalId,
                $onHandQuantity,
                $unit,
                'Saldo awal periode ' . $period['name']
                    . ' (Available ' . $availableQuantity . ' + Allocated ' . $allocatedQuantity . ')'
            );

            $periodsById = [];
            foreach ($periods as $candidatePeriod) {
                $periodsById[(int) $candidatePeriod['id']] = $candidatePeriod;
            }
            foreach ($futureHeaders as $futureHeader) {
                $futurePeriodId = (int) $futureHeader['period_id'];
                $futurePeriod = $periodsById[$futurePeriodId] ?? null;
                if ($futurePeriod === null) {
                    continue;
                }

                $futureStock = $db->table('chemical_warehouse_period_stocks')
                    ->where('warehouse_id', $warehouseId)
                    ->where('period_id', $futurePeriodId)
                    ->where('chemical_id', $chemicalId)
                    ->get()
                    ->getRowArray();
                $futureStockData = [
                    'opening_quantity'           => $onHandQuantity,
                    'opening_available_quantity' => $availableQuantity,
                    'opening_allocated_quantity' => $allocatedQuantity,
                    'quantity'                   => $onHandQuantity,
                    'allocated_quantity'         => $allocatedQuantity,
                    'unit'                       => $unit,
                    'updated_at'                 => $now,
                ];
                if ($futureStock === null) {
                    $db->table('chemical_warehouse_period_stocks')->insert($futureStockData + [
                        'warehouse_id' => $warehouseId,
                        'period_id'    => $futurePeriodId,
                        'chemical_id'  => $chemicalId,
                        'created_at'   => $futurePeriod['start_date'] . ' 00:00:00',
                    ]);
                } else {
                    $db->table('chemical_warehouse_period_stocks')
                        ->where('id', (int) $futureStock['id'])
                        ->update($futureStockData);
                }
                $this->replaceOpeningAllocationDetails(
                    $warehouseId,
                    $futurePeriod,
                    $chemicalId,
                    $allocations,
                    $unit,
                    'Allocated dibawa dari periode ' . $period['name']
                );
                $sourcePeriod = $periodsById[(int) $futureHeader['source_period_id']] ?? $period;
                $this->upsertOpeningMovement(
                    $warehouseId,
                    $futurePeriod,
                    $chemicalId,
                    $onHandQuantity,
                    $unit,
                    'Saldo awal dibawa dari periode ' . $sourcePeriod['name']
                        . ' (Available ' . $availableQuantity . ' + Allocated ' . $allocatedQuantity . ')'
                );
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak pencatatan saldo awal.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $db->transRollback();
            }
            log_message('error', 'Chemical opening balance save failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($redirect)->with('error', 'Saldo awal gagal disimpan. Periksa data dan coba kembali.');
        }

        $reopenForm = $this->request->getPost('reopen_form') === '1' ? '?reopen_form=opening' : '';

        return redirect()->to($redirect . $reopenForm)->with('success', 'Saldo awal berhasil dicatat.');
    }

    private function ensurePeriodBalances(int $warehouseId, array $selectedPeriod): void
    {
        $periods = (new AccountingPeriodModel())
            ->orderBy('start_date', 'ASC')
            ->findAll();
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

        $db = $this->warehouses->db;
        $db->transBegin();
        try {
            for ($index = 0; $index <= $selectedIndex; $index++) {
                $period = $periods[$index];
                $header = $db->table('chemical_warehouse_periods')
                    ->where('warehouse_id', $warehouseId)
                    ->where('period_id', (int) $period['id'])
                    ->get()
                    ->getRowArray();
                if ($header !== null) {
                    continue;
                }

                $sourcePeriod = $index > 0 ? $periods[$index - 1] : null;
                $db->table('chemical_warehouse_periods')->insert([
                    'warehouse_id'     => $warehouseId,
                    'period_id'        => (int) $period['id'],
                    'source_period_id' => $sourcePeriod === null ? null : (int) $sourcePeriod['id'],
                    'created_by'       => session()->get('user_id') ?: null,
                    'created_at'       => date('Y-m-d H:i:s'),
                ]);

                if ($sourcePeriod === null) {
                    $balances = $db->table('chemical_warehouse_stocks')
                        ->where('warehouse_id', $warehouseId)
                        ->get()
                        ->getResultArray();
                } else {
                    $balances = $db->table('chemical_warehouse_period_stocks')
                        ->where('warehouse_id', $warehouseId)
                        ->where('period_id', (int) $sourcePeriod['id'])
                        ->get()
                        ->getResultArray();
                }

                foreach ($balances as $balance) {
                    $quantity = (string) $balance['quantity'];
                    $allocatedQuantity = $sourcePeriod === null ? 0 : (string) $balance['allocated_quantity'];
                    $availableQuantity = $this->quantityFromMilli(
                        $this->quantityInMilli($quantity) - $this->quantityInMilli($allocatedQuantity)
                    );
                    $db->table('chemical_warehouse_period_stocks')->insert([
                        'warehouse_id'               => $warehouseId,
                        'period_id'                  => (int) $period['id'],
                        'chemical_id'                => (int) $balance['chemical_id'],
                        'opening_quantity'           => $quantity,
                        'opening_available_quantity' => $availableQuantity,
                        'opening_allocated_quantity' => $allocatedQuantity,
                        'quantity'                   => $quantity,
                        'allocated_quantity'         => $allocatedQuantity,
                        'unit'                       => $balance['unit'],
                        'created_at'                 => $period['start_date'] . ' 00:00:00',
                        'updated_at'                 => $period['start_date'] . ' 00:00:00',
                    ]);
                    $this->upsertOpeningMovement(
                        $warehouseId,
                        $period,
                        (int) $balance['chemical_id'],
                        $quantity,
                        (string) $balance['unit'],
                        $sourcePeriod === null
                            ? 'Saldo awal migrasi ke pencatatan per periode'
                            : 'Saldo awal dibawa dari periode ' . $sourcePeriod['name']
                                . ' (Available ' . $availableQuantity . ' + Allocated ' . $allocatedQuantity . ')'
                    );
                    if ($sourcePeriod !== null) {
                        $allocations = $db->table('chemical_warehouse_period_allocations')
                            ->where('warehouse_id', $warehouseId)
                            ->where('period_id', (int) $sourcePeriod['id'])
                            ->where('chemical_id', (int) $balance['chemical_id'])
                            ->where('quantity >', 0)
                            ->get()
                            ->getResultArray();
                        foreach ($allocations as $allocation) {
                            $db->table('chemical_warehouse_period_allocations')->insert([
                                'warehouse_id'           => $warehouseId,
                                'period_id'              => (int) $period['id'],
                                'chemical_id'            => (int) $balance['chemical_id'],
                                'formulation_reference'  => $allocation['formulation_reference'],
                                'opening_quantity'       => $allocation['quantity'],
                                'quantity'               => $allocation['quantity'],
                                'unit'                   => $balance['unit'],
                                'created_at'             => $period['start_date'] . ' 00:00:00',
                                'updated_at'             => $period['start_date'] . ' 00:00:00',
                            ]);
                            $this->insertMovement(
                                $warehouseId,
                                $period,
                                (int) $balance['chemical_id'],
                                'opening_allocate',
                                (string) $allocation['quantity'],
                                (string) $balance['unit'],
                                (string) $allocation['formulation_reference'],
                                'Allocated dibawa dari periode ' . $sourcePeriod['name'],
                                null,
                                null,
                                null,
                                (string) $period['start_date'],
                                null,
                                null,
                                null
                            );
                        }
                    }
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak inisialisasi saldo periode.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    private function isValidDate(string $date): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches) !== 1) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    private function validateOutgoingStockSufficiency(
        int $warehouseId,
        int $periodId,
        array $items,
        ?array $counterpartWarehouse,
        string $movementType
    ): ?string {
        $db = $this->warehouses->db;
        
        foreach ($items as $item) {
            $chemicalId = (int) $item['chemical_id'];
            $requestedQuantityMilli = $this->quantityInMilli($item['quantity']);
            
            if ($movementType === 'transfer_out' && $counterpartWarehouse !== null) {
                // Transfer keluar: periksa available di warehouse asal
                $sourceWarehouseId = $warehouseId;
            } else {
                // Keluar biasa, eksternal, adjustment: periksa available di warehouse ini
                $sourceWarehouseId = $warehouseId;
            }
            
            $stock = $db->table('chemical_warehouse_period_stocks')
                ->where('warehouse_id', $sourceWarehouseId)
                ->where('period_id', $periodId)
                ->where('chemical_id', $chemicalId)
                ->get()
                ->getRowArray();
            
            if ($stock === null) {
                $chemical = $this->chemicals->find($chemicalId);
                return 'Stok bahan kimia ' . ($chemical ? esc($chemical['trade_name']) : 'ID#' . $chemicalId) 
                    . ' belum tersedia di gudang ini untuk periode ini.';
            }
            
            $currentQuantityMilli = $this->quantityInMilli((string) $stock['quantity']);
            $allocatedQuantityMilli = $this->quantityInMilli((string) $stock['allocated_quantity']);
            $availableMilli = $currentQuantityMilli - $allocatedQuantityMilli;
            
            if ($availableMilli < $requestedQuantityMilli) {
                $chemical = $this->chemicals->find($chemicalId);
                $chemicalName = $chemical ? esc($chemical['trade_name']) : 'ID#' . $chemicalId;
                
                $availableQuantity = $this->quantityFromMilli($availableMilli);
                $requestedQuantity = $this->quantityFromMilli($requestedQuantityMilli);
                $unit = $stock['unit'];
                
                // Tentukan jenis transaksi dalam Bahasa Indonesia
                $movementTypeLabel = match($movementType) {
                    'out' => 'Pengeluaran',
                    'external_out' => 'Pengeluaran eksternal',
                    'adjust_out' => 'Adjustment berkurang',
                    'big_warehouse_return' => 'Pengembalian ke gudang besar',
                    'transfer_out' => 'Transfer keluar',
                    default => 'Transaksi keluar',
                };
                
                return $movementTypeLabel . ' tidak dapat dilakukan: Stok bahan kimia ' . $chemicalName 
                    . ' tidak mencukupi. Available: ' . $availableQuantity . ' ' . $unit 
                    . ' (diminta: ' . $requestedQuantity . ' ' . $unit . ').';
            }
        }
        
        return null;
    }

    private function quantityInMilli(string $quantity): int
    {
        [$whole, $fraction] = array_pad(explode('.', $quantity, 2), 2, '0');

        return (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
    }

    private function applyMovement(
        int $warehouseId,
        int $chemicalId,
        int $periodId,
        string $movementType,
        string $quantity,
        string $unit,
        ?int $counterpartWarehouseId
    ): void {
        $db = $this->warehouses->db;
        $quantityMilli = $this->quantityInMilli($quantity);

        // Apply stok di warehouse
        $stockDelta = match ($movementType) {
            'in', 'external_in', 'transfer_in', 'adjust_in', 'big_warehouse_in', 'release' => $quantityMilli,
            'out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return' => -$quantityMilli,
            'allocate' => 0,
            default => 0,
        };

        if ($stockDelta !== 0) {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET quantity = quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?',
                [$stockDelta, $warehouseId, $periodId, $chemicalId]
            );
        }

        // Apply allocated quantity
        if ($movementType === 'allocate') {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET allocated_quantity = allocated_quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?',
                [$quantityMilli, $warehouseId, $periodId, $chemicalId]
            );
        } elseif ($movementType === 'release') {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET allocated_quantity = allocated_quantity - ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?',
                [$quantityMilli, $warehouseId, $periodId, $chemicalId]
            );
        }

        // Apply transfer di counterpart
        if ($counterpartWarehouseId !== null && in_array($movementType, ['transfer_in', 'transfer_out'], true)) {
            $counterpartDelta = $movementType === 'transfer_in' ? -$quantityMilli : $quantityMilli;
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET quantity = quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?',
                [$counterpartDelta, $counterpartWarehouseId, $periodId, $chemicalId]
            );
        }
    }

    private function reverseMovement(
        int $warehouseId,
        int $chemicalId,
        int $periodId,
        string $movementType,
        string $quantity,
        string $unit,
        ?int $counterpartWarehouseId
    ): void {
        $db = $this->warehouses->db;
        $quantityMilli = $this->quantityInMilli($quantity);

        // Reverse stok di warehouse asal
        $stockDelta = match ($movementType) {
            'in', 'external_in', 'transfer_in', 'adjust_in', 'big_warehouse_in', 'release' => -$quantityMilli,
            'out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return' => $quantityMilli,
            'allocate' => 0, // allocated quantity akan di-handle terpisah
            default => 0,
        };

        if ($stockDelta !== 0) {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET quantity = quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?',
                [$stockDelta, $warehouseId, $periodId, $chemicalId]
            );
        }

        // Reverse allocated quantity untuk allocate/release
        if ($movementType === 'allocate') {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET allocated_quantity = allocated_quantity - ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?',
                [$quantityMilli, $warehouseId, $periodId, $chemicalId]
            );
        } elseif ($movementType === 'release') {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET allocated_quantity = allocated_quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?',
                [$quantityMilli, $warehouseId, $periodId, $chemicalId]
            );
        }

        // Reverse transfer di counterpart warehouse
        if ($counterpartWarehouseId !== null && in_array($movementType, ['transfer_in', 'transfer_out'], true)) {
            $counterpartDelta = $movementType === 'transfer_in' ? $quantityMilli : -$quantityMilli;
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET quantity = quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?',
                [$counterpartDelta, $counterpartWarehouseId, $periodId, $chemicalId]
            );
        }
    }

    private function quantityFromMilli(int $quantity): string
    {
        return intdiv($quantity, 1000) . '.' . str_pad((string) ($quantity % 1000), 3, '0', STR_PAD_LEFT);
    }

    /**
     * @param array<string, string> $allocations
     */
    private function replaceOpeningAllocationDetails(
        int $warehouseId,
        array $period,
        int $chemicalId,
        array $allocations,
        string $unit,
        string $note
    ): void {
        $db = $this->warehouses->db;
        $periodId = (int) $period['id'];
        $db->table('chemical_warehouse_period_allocations')
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', $periodId)
            ->where('chemical_id', $chemicalId)
            ->delete();
        $db->table('chemical_stock_movements')
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', $periodId)
            ->where('chemical_id', $chemicalId)
            ->where('movement_type', 'opening_allocate')
            ->delete();

        foreach ($allocations as $reference => $quantity) {
            $db->table('chemical_warehouse_period_allocations')->insert([
                'warehouse_id'          => $warehouseId,
                'period_id'             => $periodId,
                'chemical_id'           => $chemicalId,
                'formulation_reference' => $reference,
                'opening_quantity'      => $quantity,
                'quantity'              => $quantity,
                'unit'                  => $unit,
                'created_at'            => $period['start_date'] . ' 00:00:00',
                'updated_at'            => $period['start_date'] . ' 00:00:00',
            ]);
            $this->insertMovement(
                $warehouseId,
                $period,
                $chemicalId,
                'opening_allocate',
                $quantity,
                $unit,
                $reference,
                $note,
                null,
                null,
                null,
                (string) $period['start_date'],
                null,
                null,
                null
            );
        }
    }

    private function insertMovement(
        int $warehouseId,
        array $period,
        int $chemicalId,
        string $movementType,
        string $quantity,
        string $unit,
        string $reference,
        string $note,
        ?string $purpose,
        ?int $counterpartWarehouseId,
        ?string $movementGroupId,
        string $transactionDate,
        ?string $usageCategory = null,
        ?string $expiredDate = null,
        ?string $batchNumber = null
    ): void {
        $this->warehouses->db->table('chemical_stock_movements')->insert([
            'warehouse_id'             => $warehouseId,
            'period_id'                => (int) $period['id'],
            'chemical_id'              => $chemicalId,
            'movement_type'            => $movementType,
            'movement_purpose'         => $purpose,
            'counterpart_warehouse_id' => $counterpartWarehouseId,
            'movement_group_id'        => $movementGroupId,
            'quantity'                 => $quantity,
            'unit'                     => $unit,
            'reference'                => $reference === '' ? null : $reference,
            'note'                     => $note === '' ? null : $note,
            'usage_category'           => $usageCategory,
            'expired_date'             => $expiredDate,
            'batch_number'             => $batchNumber,
            'created_by'               => session()->get('user_id') ?: null,
            'created_at'               => $transactionDate . ' ' . date('H:i:s'),
        ]);
    }

    private function upsertOpeningMovement(
        int $warehouseId,
        array $period,
        int $chemicalId,
        string $quantity,
        string $unit,
        string $note
    ): void {
        $db = $this->warehouses->db;
        $openingMovement = $db->table('chemical_stock_movements')
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', (int) $period['id'])
            ->where('chemical_id', $chemicalId)
            ->where('movement_type', 'opening')
            ->get()
            ->getRowArray();
        $movementData = [
            'warehouse_id'  => $warehouseId,
            'period_id'     => (int) $period['id'],
            'chemical_id'   => $chemicalId,
            'movement_type' => 'opening',
            'quantity'      => $quantity,
            'unit'          => $unit,
            'reference'     => 'Saldo awal',
            'note'          => $note,
            'created_by'    => session()->get('user_id') ?: null,
            'created_at'    => $period['start_date'] . ' 00:00:00',
        ];
        if ($openingMovement === null) {
            $db->table('chemical_stock_movements')->insert($movementData);
        } else {
            $db->table('chemical_stock_movements')
                ->where('id', (int) $openingMovement['id'])
                ->update($movementData);
        }
    }

    public function getMovement(int $warehouseId, int $movementId)
    {
        $warehouse = $this->warehouses->find($warehouseId);
        if (! $warehouse) {
            return $this->response->setJSON(['success' => false, 'message' => 'Gudang tidak ditemukan.']);
        }

        $context = $this->periodContext->get();
        if ($context['mode'] !== 'period' || $context['selected'] === null) {
            return $this->response->setJSON(['success' => false, 'message' => 'Periode tidak valid.']);
        }

        $db = $this->warehouses->db;
        $movement = $db->table('chemical_stock_movements')
            ->select('chemical_stock_movements.*, chemicals.part_no, chemicals.trade_name')
            ->join('chemicals', 'chemicals.id = chemical_stock_movements.chemical_id')
            ->where('chemical_stock_movements.id', $movementId)
            ->where('chemical_stock_movements.warehouse_id', $warehouseId)
            ->where('chemical_stock_movements.period_id', (int) $context['selected']['id'])
            ->get()
            ->getRowArray();

        if (! $movement || in_array($movement['movement_type'], ['opening', 'opening_allocate'], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Transaksi tidak ditemukan atau tidak dapat diedit.']);
        }

        return $this->response->setJSON(['success' => true, 'movement' => $movement]);
    }

    public function updateMovement(int $warehouseId, int $movementId)
    {
        $warehouse = $this->warehouses->find($warehouseId);
        if (! $warehouse) {
            return redirect()->back()->with('error', 'Gudang tidak ditemukan.');
        }

        $context = $this->periodContext->get();
        if ($context['mode'] !== 'period' || $context['selected'] === null || $context['selected']['status'] !== 'open') {
            return redirect()->back()->with('error', 'Transaksi hanya dapat diubah pada periode terbuka.');
        }

        $db = $this->warehouses->db;
        $oldMovement = $db->table('chemical_stock_movements')
            ->where('id', $movementId)
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', (int) $context['selected']['id'])
            ->get()
            ->getRowArray();

        if (! $oldMovement || in_array($oldMovement['movement_type'], ['opening', 'opening_allocate'], true)) {
            return redirect()->back()->with('error', 'Transaksi tidak ditemukan atau tidak dapat diedit.');
        }

        $rules = [
            'quantity'   => 'required|regex_match[/^\d+(\.\d{1,3})?$/]',
            'reference'  => 'permit_empty|max_length[100]',
            'note'       => 'permit_empty|max_length[2000]',
            'usage_category' => 'permit_empty|max_length[100]',
            'expired_date'   => 'permit_empty|valid_date[Y-m-d]',
            'batch_number'   => 'permit_empty|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $newQuantity = $this->postString('quantity');
        $reference = trim($this->postString('reference'));
        $note = trim($this->postString('note'));
        $usageCategory = trim($this->postString('usage_category'));
        $expiredDate = trim($this->postString('expired_date'));
        $batchNumber = trim($this->postString('batch_number'));

        $db->transStart();

        // Reverse old movement
        $this->reverseMovement(
            $warehouseId,
            (int) $oldMovement['chemical_id'],
            (int) $context['selected']['id'],
            (string) $oldMovement['movement_type'],
            (string) $oldMovement['quantity'],
            (string) $oldMovement['unit'],
            isset($oldMovement['counterpart_warehouse_id']) ? (int) $oldMovement['counterpart_warehouse_id'] : null
        );

        // Apply new movement
        $this->applyMovement(
            $warehouseId,
            (int) $oldMovement['chemical_id'],
            (int) $context['selected']['id'],
            (string) $oldMovement['movement_type'],
            $newQuantity,
            (string) $oldMovement['unit'],
            isset($oldMovement['counterpart_warehouse_id']) ? (int) $oldMovement['counterpart_warehouse_id'] : null
        );

        // Update record
        $db->table('chemical_stock_movements')
            ->where('id', $movementId)
            ->update([
                'quantity'       => $newQuantity,
                'reference'      => $reference !== '' ? $reference : null,
                'note'           => $note !== '' ? $note : null,
                'usage_category' => $usageCategory !== '' ? $usageCategory : null,
                'expired_date'   => $expiredDate !== '' ? $expiredDate : null,
                'batch_number'   => $batchNumber !== '' ? $batchNumber : null,
            ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal mengubah transaksi.');
        }

        return redirect()->back()->with('success', 'Transaksi berhasil diubah.');
    }

    public function deleteMovement(int $warehouseId, int $movementId)
    {
        $warehouse = $this->warehouses->find($warehouseId);
        if (! $warehouse) {
            return redirect()->to('/warehouse/chemical-warehouses')->with('error', 'Gudang tidak ditemukan.');
        }

        $context = $this->periodContext->get();
        if ($context['mode'] !== 'period' || $context['selected'] === null || $context['selected']['status'] !== 'open') {
            return redirect()->back()->with('error', 'Transaksi hanya dapat dihapus pada periode terbuka.');
        }

        $db = $this->warehouses->db;
        $movement = $db->table('chemical_stock_movements')
            ->where('id', $movementId)
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', (int) $context['selected']['id'])
            ->get()
            ->getRowArray();

        if (! $movement) {
            return redirect()->back()->with('error', 'Transaksi tidak ditemukan.');
        }

        // Tidak bisa delete opening balance
        if (in_array($movement['movement_type'], ['opening', 'opening_allocate'], true)) {
            return redirect()->back()->with('error', 'Saldo awal tidak dapat dihapus melalui riwayat transaksi.');
        }

        $db->transStart();

        // Reverse stock
        $this->reverseMovement(
            $warehouseId,
            (int) $movement['chemical_id'],
            (int) $context['selected']['id'],
            (string) $movement['movement_type'],
            (string) $movement['quantity'],
            (string) $movement['unit'],
            isset($movement['counterpart_warehouse_id']) ? (int) $movement['counterpart_warehouse_id'] : null
        );

        // Delete movement
        $db->table('chemical_stock_movements')->delete(['id' => $movementId]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal menghapus transaksi.');
        }

        return redirect()->back()->with('success', 'Transaksi berhasil dihapus.');
    }

    public function getConfig(int $warehouseId)
    {
        if (! $this->warehouses->find($warehouseId)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gudang kimia tidak ditemukan.',
            ]);
        }

        $config = config('ChemicalWarehouse');

        return $this->response->setJSON([
            'success' => true,
            'config'  => [
                'default_expiry_months' => $config->defaultExpiryMonths,
            ],
        ]);
    }

    public function saveConfig(int $warehouseId)
    {
        if (! $this->warehouses->find($warehouseId)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gudang kimia tidak ditemukan.',
            ]);
        }

        $rules = [
            'default_expiry_months' => 'required|integer|greater_than[0]|less_than_equal_to[120]',
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $defaultExpiryMonths = (int) $this->request->getPost('default_expiry_months');
        $configFilePath = APPPATH . '../Modules/Warehouse/Config/ChemicalWarehouse.php';

        if (! is_writable($configFilePath)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'File konfigurasi tidak dapat ditulis. Pastikan file memiliki write permission.',
            ]);
        }

        $currentContent = file_get_contents($configFilePath);
        if ($currentContent === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal membaca file konfigurasi.',
            ]);
        }

        $newContent = preg_replace(
            '/public int \$defaultExpiryMonths = \d+;/',
            'public int $defaultExpiryMonths = ' . $defaultExpiryMonths . ';',
            $currentContent
        );

        if ($newContent === null || $newContent === $currentContent) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate konfigurasi.',
            ]);
        }

        if (file_put_contents($configFilePath, $newContent) === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan file konfigurasi.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Konfigurasi berhasil disimpan. Refresh halaman untuk melihat perubahan.',
        ]);
    }

    private function validatedWarehouse(?int $id = null): ?array
    {
        $uniqueCodeRule = $id === null
            ? 'is_unique[chemical_warehouses.code]'
            : 'is_unique[chemical_warehouses.code,id,' . $id . ']';
        $rules = [
            'code'        => 'required|min_length[2]|max_length[30]|' . $uniqueCodeRule,
            'name'        => 'required|min_length[2]|max_length[120]',
            'location'    => 'permit_empty|max_length[255]',
            'description' => 'permit_empty|max_length[2000]',
            'status'      => 'required|in_list[active,inactive]',
        ];
        if (! $this->validate($rules)) {
            return null;
        }

        return [
            'code'        => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'        => trim((string) $this->request->getPost('name')),
            'location'    => trim((string) $this->request->getPost('location')),
            'description' => trim((string) $this->request->getPost('description')),
            'status'      => (string) $this->request->getPost('status'),
        ];
    }

    private function postString(string $key): string
    {
        $value = $this->request->getPost($key);

        return is_string($value) || is_numeric($value) ? (string) $value : '';
    }
}
