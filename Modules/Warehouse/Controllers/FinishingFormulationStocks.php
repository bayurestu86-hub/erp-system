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
    private const DETAILS_TABLE = 'finishing_formulation_details';
    private const ITEMS_TABLE = 'finishing_formulation_items';
    private const INCOMING_TYPES = ['production_in', 'adjust_in'];
    private const OUTGOING_TYPES = ['issue', 'adjust_out'];
    private const OPENING_TYPES = ['opening', 'opening_adjust'];
    private const STOCK_RECORD_TYPES = ['production_in', 'issue', 'adjust_in', 'adjust_out'];

    private ChemicalWarehouseModel $warehouses;
    private AccountingPeriodContext $periodContext;

    public function __construct()
    {
        $this->warehouses = new ChemicalWarehouseModel();
        $this->periodContext = new AccountingPeriodContext();
    }

    public function index()
    {
        $allWarehouses = $this->warehouses->orderBy('name', 'ASC')->findAll();
        $assignedIds = $this->assignedWarehouseIds();
        // Gudang yang bisa dipilih = gudang yang ditetapkan di Master Formulasi (belum ada pengaturan = semua gudang).
        $warehouses = $assignedIds === []
            ? $allWarehouses
            : array_values(array_filter(
                $allWarehouses,
                static fn (array $candidate): bool => in_array((int) $candidate['id'], $assignedIds, true)
            ));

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
        foreach ($allWarehouses as $candidate) {
            if ((int) $candidate['id'] === $warehouseId) {
                $warehouse = $candidate;
                break;
            }
        }
        if ($warehouseId > 0 && $warehouse === null) {
            return redirect()->to('/warehouse/formulation-stocks')
                ->with('error', 'Gudang yang dipilih tidak ditemukan.');
        }
        $warehouseAssigned = $warehouse !== null && $this->isWarehouseAssigned($warehouseId, $assignedIds);

        $periodContext = $this->periodContext->get();
        $periodReady = $periodContext['mode'] === 'period' && $periodContext['selected'] !== null;
        $asOf = $this->validAsOf($periodContext);

        // Semua versi formulasi tampil otomatis pada gudang yang ditetapkan di Master Formulasi.
        $formulations = [];
        if ($warehouseAssigned) {
            $formulations = db_connect()->table(self::DETAILS_TABLE . ' d')
                ->select('d.id, d.part_no, d.version, d.status, d.tag, h.group_name, h.process_name, h.segment')
                ->join('finishing_formulation_headers h', 'h.id = d.header_id')
                ->orderBy('d.part_no', 'ASC')
                ->orderBy('d.version', 'DESC')
                ->get()
                ->getResultArray();
        }

        $stockSummary = [
            'formulation_count' => count($formulations),
            'opening_total'     => 0,
            'incoming_total'    => 0,
            'outgoing_total'    => 0,
            'ending_total'      => 0,
        ];
        $openingEditable = false;
        $openingBalances = [];

        if ($warehouse !== null && $periodReady) {
            $this->ensurePeriodBalances($warehouseId, $periodContext['selected']);
            $periodId = (int) $periodContext['selected']['id'];
            $db = db_connect();

            $summaryRow = $db->query(
                'SELECT COALESCE(SUM(s.opening_quantity), 0) AS opening_total
                    FROM ' . self::BALANCES_TABLE . ' s
                    WHERE s.warehouse_id = ? AND s.period_id = ?',
                [$warehouseId, $periodId]
            )->getRowArray();
            $flows = $this->flowTotals($warehouseId, $periodId, $asOf);
            $endingRow = $this->endingTotal($warehouseId, $periodId, $asOf);
            $stockSummary = array_merge($stockSummary, $summaryRow ?? [], $flows, $endingRow);

            // Saldo awal hanya dapat diubah pada periode pertama gudang.
            $periodWarehouse = $db->table(self::PERIODS_TABLE)
                ->where('warehouse_id', $warehouseId)
                ->where('period_id', $periodId)
                ->get()
                ->getRowArray();
            $openingEditable = $periodWarehouse !== null && $periodWarehouse['source_period_id'] === null
                && $periodContext['selected']['status'] === 'open';
            foreach ($db->table(self::BALANCES_TABLE)
                ->select('formulation_detail_id, opening_quantity')
                ->where('warehouse_id', $warehouseId)
                ->where('period_id', $periodId)
                ->get()
                ->getResultArray() as $balance) {
                $openingBalances[(int) $balance['formulation_detail_id']] = $balance['opening_quantity'];
            }
        }

        $defaultDate = date('Y-m-d');
        if ($periodReady) {
            $period = $periodContext['selected'];
            if ($defaultDate < $period['start_date'] || $defaultDate > $period['end_date']) {
                $defaultDate = $period['start_date'];
            }
        }

        return $this->render('Modules\Warehouse\Views\finishing_formulation_stocks', [
            'title'             => 'Stok Formulasi',
            'warehouses'        => $warehouses,
            'warehouse'         => $warehouse,
            'warehouseAssigned' => $warehouseAssigned,
            'periodContext'     => $periodContext,
            'asOf'              => $asOf,
            'stockSummary'      => $stockSummary,
            'formulations'      => $formulations,
            'openingEditable'   => $openingEditable,
            'openingBalances'   => $openingBalances,
            'defaultDate'       => $defaultDate,
        ]);
    }

    /** Ringkasan kartu (JSON) untuk tanggal as_of, dipakai tanpa muat ulang halaman. */
    public function summary()
    {
        $warehouseId = filter_var($this->request->getGet('warehouse_id'), FILTER_VALIDATE_INT);
        $period = $this->selectedPeriod();
        if ($warehouseId === false || $warehouseId < 1 || $period === null) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Gudang atau periode belum dipilih.']);
        }
        $warehouseId = (int) $warehouseId;
        $periodId = (int) $period['id'];
        $asOf = $this->validAsOf(['mode' => 'period', 'selected' => $period]);
        $opening = db_connect()->query(
            'SELECT COALESCE(SUM(opening_quantity), 0) AS opening_total FROM ' . self::BALANCES_TABLE . ' WHERE warehouse_id = ? AND period_id = ?',
            [$warehouseId, $periodId]
        )->getRowArray();
        $flows = $this->flowTotals($warehouseId, $periodId, $asOf);
        $ending = $this->endingTotal($warehouseId, $periodId, $asOf);
        $count = count($this->assignedWarehouseIds()) === 0 || $this->isWarehouseAssigned($warehouseId, $this->assignedWarehouseIds())
            ? (int) db_connect()->table(self::DETAILS_TABLE)->countAllResults()
            : 0;

        return $this->response->setJSON([
            'as_of'             => $asOf,
            'formulation_count' => $count,
            'opening_total'     => (float) $opening['opening_total'],
            'incoming_total'    => (float) $flows['incoming_total'],
            'outgoing_total'    => (float) $flows['outgoing_total'],
            'ending_total'      => (float) $ending['ending_total'],
        ]);
    }

    /** Daftar saldo per versi formulasi. Mendukung filter kolom dan saldo pada tanggal tertentu (as_of). */
    public function stockDatatable()
    {
        $params = $this->datatableParams([
            1 => 'd.part_no', 2 => 'd.version', 3 => 'h.group_name', 4 => 'h.process_name', 5 => 'd.status',
            6 => 'opening_quantity', 7 => 'incoming_quantity', 8 => 'outgoing_quantity', 9 => 'stock_quantity',
        ], 'd.part_no', 'asc');
        $draw = $params['draw'];
        $start = $params['start'];
        $length = $params['length'];
        $search = $params['search'];
        $orderBy = $params['orderBy'];
        $direction = $params['direction'];

        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $period = $this->selectedPeriod();
        if ($warehouseId === false || $warehouseId < 1 || $period === null) {
            return $this->emptyDatatable($draw);
        }
        $warehouseId = (int) $warehouseId;
        $periodId = (int) $period['id'];
        $asOf = $this->validAsOf(['mode' => 'period', 'selected' => $period]);
        $db = db_connect();

        $wid = (int) $warehouseId;
        $pid = $periodId;
        $dateSql = $asOf !== null ? ' AND m.transaction_date <= ' . $db->escape($asOf) : '';
        $incoming = "(SELECT COALESCE(SUM(m.quantity), 0) FROM " . self::MOVEMENTS_TABLE . " m
            WHERE m.warehouse_id = {$wid} AND m.period_id = {$pid} AND m.formulation_detail_id = d.id
            AND m.movement_type IN ('production_in', 'adjust_in'){$dateSql})";
        $outgoing = "(SELECT COALESCE(SUM(m.quantity), 0) FROM " . self::MOVEMENTS_TABLE . " m
            WHERE m.warehouse_id = {$wid} AND m.period_id = {$pid} AND m.formulation_detail_id = d.id
            AND m.movement_type IN ('issue', 'adjust_out'){$dateSql})";
        $regular = "(SELECT COUNT(*) FROM " . self::MOVEMENTS_TABLE . " m
            WHERE m.warehouse_id = {$wid} AND m.period_id = {$pid} AND m.formulation_detail_id = d.id
            AND m.movement_type NOT IN ('opening', 'opening_adjust'))";

        $builder = $db->table(self::DETAILS_TABLE . ' d')
            ->join('finishing_formulation_headers h', 'h.id = d.header_id')
            ->join(
                self::BALANCES_TABLE . ' s',
                's.formulation_detail_id = d.id AND s.warehouse_id = ' . $wid . ' AND s.period_id = ' . $pid,
                'left',
                false
            );
        if (! $this->isWarehouseAssigned($wid, $this->assignedWarehouseIds())) {
            $builder->where('0 = 1', null, false);
        }

        // Filter per kolom.
        $this->applyColumnFilters($builder, $this->request->getPost('filters'));

        $totalRecords = (clone $builder)->countAllResults();
        if ($search !== '') {
            $builder->groupStart()
                ->like('d.part_no', $search)
                ->orLike('h.group_name', $search)
                ->orLike('h.process_name', $search)
                ->orLike('d.status', $search)
                ->groupEnd();
        }

        // Stok akhir: saldo periode, atau saldo awal + masuk - keluar sampai tanggal as_of.
        $stockExpr = $asOf !== null
            ? "(COALESCE(s.opening_quantity, 0) + {$incoming} - {$outgoing})"
            : 'COALESCE(s.quantity, 0)';

        $filters = $this->request->getPost('filters');
        if (is_array($filters)) {
            $min = $this->decimalOrNull($filters['min_stock'] ?? null);
            $max = $this->decimalOrNull($filters['max_stock'] ?? null);
            if ($min !== null) {
                $builder->where("{$stockExpr} >=", $min, false);
            }
            if ($max !== null) {
                $builder->where("{$stockExpr} <=", $max, false);
            }
        }
        $filteredRecords = (clone $builder)->countAllResults();

        $builder->select(
            'd.id AS formulation_detail_id, d.part_no, d.version, d.status, d.tag, '
            . 'h.group_name, h.process_name, h.segment, '
            . 'COALESCE(s.opening_quantity, 0) AS opening_quantity, '
            . "{$incoming} AS incoming_quantity, "
            . "{$outgoing} AS outgoing_quantity, "
            . "{$stockExpr} AS stock_quantity, "
            . "({$regular} = 0) AS can_edit_opening",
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
        $params = $this->datatableParams([
            1 => 'm.transaction_date', 2 => 'd.part_no', 3 => 'd.version', 4 => 'm.movement_type',
            5 => 'm.reference', 6 => 'm.quantity', 7 => 'u.full_name',
        ], 'm.transaction_date', 'desc');
        $draw = $params['draw'];
        $start = $params['start'];
        $length = $params['length'];
        $search = $params['search'];
        $orderBy = $params['orderBy'];
        $direction = $params['direction'];

        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $period = $this->selectedPeriod();
        if ($warehouseId === false || $warehouseId < 1 || $period === null) {
            return $this->emptyDatatable($draw);
        }

        $builder = db_connect()->table(self::MOVEMENTS_TABLE . ' m')
            ->join(self::DETAILS_TABLE . ' d', 'd.id = m.formulation_detail_id')
            ->join('users u', 'u.id = m.created_by', 'left')
            ->where('m.warehouse_id', (int) $warehouseId)
            ->where('m.period_id', (int) $period['id']);

        $filters = $this->request->getPost('filters');
        if (is_array($filters)) {
            $type = (string) ($filters['movement_type'] ?? '');
            if ($type !== '' && in_array($type, array_merge(self::STOCK_RECORD_TYPES, self::OPENING_TYPES), true)) {
                $builder->where('m.movement_type', $type);
            }
            $from = (string) ($filters['date_from'] ?? '');
            $to = (string) ($filters['date_to'] ?? '');
            if ($this->isValidDate($from)) {
                $builder->where('m.transaction_date >=', $from);
            }
            if ($this->isValidDate($to)) {
                $builder->where('m.transaction_date <=', $to);
            }
            $partNo = trim((string) ($filters['part_no'] ?? ''));
            if ($partNo !== '') {
                $builder->like('d.part_no', $partNo);
            }
        }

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
        $builder->select('m.id, m.transaction_date, m.movement_type, m.quantity, m.reference, m.note, d.part_no, d.version, u.full_name AS created_by_name')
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

    /** Catat transaksi (penerimaan, pengeluaran, adjustment). Saldo awal memakai form sendiri. */
    public function storeMovement()
    {
        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $detailId = filter_var($this->request->getPost('formulation_detail_id'), FILTER_VALIDATE_INT);
        $movementType = trim($this->postString('movement_type'));
        $transactionDate = trim($this->postString('transaction_date'));
        $quantity = trim($this->postString('quantity'));
        $reference = trim($this->postString('reference'));
        $note = trim($this->postString('note'));
        $redirect = $this->stockRedirect($warehouseId);

        if (
            $warehouseId === false || $warehouseId < 1
            || $detailId === false || $detailId < 1
            || ! in_array($movementType, self::STOCK_RECORD_TYPES, true)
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
        if (! $this->isWarehouseAssigned((int) $warehouseId, $this->assignedWarehouseIds())) {
            return redirect()->to($redirect)->withInput()->with('error', 'Gudang ini belum ditetapkan untuk formulasi finishing.');
        }
        if (db_connect()->table(self::DETAILS_TABLE)->where('id', (int) $detailId)->countAllResults() === 0) {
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
            if ($movementType === 'production_in') {
                // Hasil produksi memakai kimia yang sudah dialokasikan, sesuai komposisi resep.
                $this->consumeAllocatedChemicals($db, (int) $warehouseId, (int) $period['id'], (int) $detailId, $quantityMilli, $now);
            }
            $this->applyMovement($db, (int) $warehouseId, (int) $period['id'], (int) $detailId, $movementType, $quantityMilli, $transactionDate, $reference, $note, $now);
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

        return redirect()->to($redirect)->with('success', $this->movementLabel($movementType) . ' berhasil dicatat.');
    }

    /** Saldo awal massal: semua versi formulasi gudang tampil di form; baris kosong dilewati. */
    public function storeOpeningBalances()
    {
        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $rawQuantities = $this->request->getPost('quantities');
        $redirect = $this->stockRedirect($warehouseId);
        $fail = static fn (string $message) => redirect()->to($redirect)->withInput()
            ->with('error', $message)->with('reopen', 'opening');

        if ($warehouseId === false || $warehouseId < 1 || ! is_array($rawQuantities)) {
            return $fail('Gudang saldo awal tidak valid.');
        }
        $warehouse = $this->warehouses->find((int) $warehouseId);
        if ($warehouse === null || $warehouse['status'] !== 'active') {
            return $fail('Gudang tidak ditemukan atau nonaktif.');
        }
        if (! $this->isWarehouseAssigned((int) $warehouseId, $this->assignedWarehouseIds())) {
            return $fail('Gudang ini belum ditetapkan untuk formulasi finishing di Master Formulasi.');
        }

        $entries = [];
        foreach ($rawQuantities as $key => $value) {
            $detailId = filter_var($key, FILTER_VALIDATE_INT);
            if ($detailId === false || $detailId < 1) {
                continue;
            }
            $text = str_replace(',', '.', trim(is_scalar($value) ? (string) $value : ''));
            if ($text === '') {
                continue;
            }
            if (preg_match('/^\d{1,12}(?:\.\d{1,3})?$/', $text) !== 1) {
                return $fail('Jumlah saldo awal harus berupa angka KG dengan maksimal 3 desimal.');
            }
            $milli = $this->quantityInMilli($text);
            if ($milli > 0) {
                $entries[$detailId] = $milli;
            }
        }
        if ($entries === []) {
            return $fail('Isi jumlah saldo awal untuk minimal satu formulasi.');
        }

        $db = db_connect();
        $details = [];
        foreach ($db->table(self::DETAILS_TABLE . ' d')
            ->select('d.id, d.part_no, d.version')
            ->whereIn('d.id', array_keys($entries))
            ->get()
            ->getResultArray() as $row) {
            $details[(int) $row['id']] = $row;
        }
        if (count($details) !== count($entries)) {
            return $fail('Ada versi formulasi yang tidak ditemukan. Muat ulang halaman lalu coba lagi.');
        }

        $period = $this->openingPeriod((int) $warehouseId, $fail);
        if ($period instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $period;
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            foreach ($entries as $detailId => $quantityMilli) {
                try {
                    $this->applyMovement($db, (int) $warehouseId, (int) $period['id'], $detailId, 'opening', $quantityMilli, (string) $period['start_date'], 'Saldo awal', '', $now);
                } catch (DomainException $exception) {
                    $label = $details[$detailId]['part_no'] . ' v' . $details[$detailId]['version'];
                    throw new DomainException($label . ': ' . $exception->getMessage());
                }
            }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak saldo awal formulasi.');
            }
            $db->transCommit();
        } catch (DomainException $exception) {
            $db->transRollback();
            return $fail($exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Finishing formulation opening balances failed: {message}', ['message' => $exception->getMessage()]);
            return $fail('Saldo awal formulasi gagal disimpan.');
        }

        return redirect()->to($redirect)->with('success', 'Saldo awal ' . count($entries) . ' formulasi berhasil dicatat.');
    }

    /**
     * Edit saldo awal satu versi formulasi. Perubahan dicatat sebagai baris riwayat "opening_adjust"
     * (selisih, bisa negatif), bukan menimpa angka lama, agar jejak audit tetap ada.
     */
    public function updateOpeningBalance()
    {
        $warehouseId = filter_var($this->request->getPost('warehouse_id'), FILTER_VALIDATE_INT);
        $detailId = filter_var($this->request->getPost('formulation_detail_id'), FILTER_VALIDATE_INT);
        $newText = str_replace(',', '.', trim($this->postString('opening_quantity')));
        $reference = trim($this->postString('reference'));
        $note = trim($this->postString('note'));
        $redirect = $this->stockRedirect($warehouseId);
        $fail = static fn (string $message) => redirect()->to($redirect)->withInput()
            ->with('error', $message)->with('reopen', 'edit_opening');

        if ($warehouseId === false || $warehouseId < 1 || $detailId === false || $detailId < 1) {
            return $fail('Data saldo awal tidak valid.');
        }
        if (preg_match('/^\d{1,12}(?:\.\d{1,3})?$/', $newText) !== 1) {
            return $fail('Saldo awal harus berupa angka KG (maksimal 3 desimal, tidak boleh negatif).');
        }
        if (mb_strlen($reference) < 1 || mb_strlen($reference) > 100 || mb_strlen($note) > 2000) {
            return $fail('Referensi wajib diisi (maksimal 100 karakter).');
        }
        $warehouse = $this->warehouses->find((int) $warehouseId);
        if ($warehouse === null || $warehouse['status'] !== 'active') {
            return $fail('Gudang tidak ditemukan atau nonaktif.');
        }
        if (! $this->isWarehouseAssigned((int) $warehouseId, $this->assignedWarehouseIds())) {
            return $fail('Gudang ini belum ditetapkan untuk formulasi finishing di Master Formulasi.');
        }

        $period = $this->openingPeriod((int) $warehouseId, $fail);
        if ($period instanceof \CodeIgniter\HTTP\RedirectResponse) {
            return $period;
        }

        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $balance = $db->query(
                'SELECT opening_quantity, quantity FROM ' . self::BALANCES_TABLE
                . ' WHERE warehouse_id = ? AND period_id = ? AND formulation_detail_id = ? FOR UPDATE',
                [(int) $warehouseId, (int) $period['id'], (int) $detailId]
            )->getRowArray();
            if ($balance === null) {
                throw new DomainException('Saldo formulasi tidak ditemukan.');
            }
            $targetMilli = $this->quantityInMilli($newText);
            $currentOpeningMilli = $this->quantityInMilli((string) $balance['opening_quantity']);
            $deltaMilli = $targetMilli - $currentOpeningMilli;
            if ($deltaMilli === 0) {
                $db->transRollback();
                return redirect()->to($redirect)->with('success', 'Saldo awal tidak berubah.');
            }
            $this->applyMovement($db, (int) $warehouseId, (int) $period['id'], (int) $detailId, 'opening_adjust', $deltaMilli, (string) $period['start_date'], $reference, $note, $now);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak koreksi saldo awal.');
            }
            $db->transCommit();
        } catch (DomainException $exception) {
            $db->transRollback();
            return $fail($exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Finishing formulation opening adjust failed: {message}', ['message' => $exception->getMessage()]);
            return $fail('Koreksi saldo awal gagal disimpan.');
        }

        return redirect()->to($redirect)->with('success', 'Saldo awal berhasil diperbarui.');
    }

    /** Rincian resep: komponen kimia dan kebutuhannya (KG) berdasarkan stok formulasi pada tanggal as_of. */
    public function recipe(int $detailId)
    {
        $warehouseId = filter_var($this->request->getGet('warehouse_id'), FILTER_VALIDATE_INT);
        $period = $this->selectedPeriod();
        if ($warehouseId === false || $warehouseId < 1 || $period === null) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Gudang atau periode belum dipilih.']);
        }
        $db = db_connect();
        $detail = $db->table(self::DETAILS_TABLE . ' d')
            ->select('d.id, d.part_no, d.version, d.status, d.tag, h.group_name, h.process_name')
            ->join('finishing_formulation_headers h', 'h.id = d.header_id')
            ->where('d.id', $detailId)
            ->get()->getRowArray();
        if ($detail === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Versi formulasi tidak ditemukan.']);
        }

        $asOf = $this->validAsOf(['mode' => 'period', 'selected' => $period]);
        $stockKg = $this->stockKgFor((int) $warehouseId, (int) $period['id'], $detailId, $asOf);

        $items = $db->table(self::ITEMS_TABLE . ' i')
            ->select('i.chemical_id, i.dosage, i.dosage_unit, i.sequence, c.part_no, c.trade_name, c.is_tracked')
            ->join('chemicals c', 'c.id = i.chemical_id', 'left')
            ->where('i.detail_version_id', $detailId)
            ->orderBy('i.sequence', 'ASC')
            ->get()->getResultArray();

        $rows = [];
        $percentTotal = 0.0;
        foreach ($items as $item) {
            $percent = $this->isPercentUnit((string) $item['dosage_unit']);
            $dosage = (float) $item['dosage'];
            if ($percent) {
                $percentTotal += $dosage;
            }
            $rows[] = [
                'chemical_id' => (int) $item['chemical_id'],
                'part_no'     => $item['part_no'],
                'trade_name'  => $item['trade_name'],
                'dosage'      => $dosage,
                'dosage_unit' => $item['dosage_unit'],
                // Hanya satuan persen yang bisa dihitung ke KG; satuan lain ditampilkan apa adanya.
                'kg'          => $percent ? round($stockKg * $dosage / 100, 3) : null,
                'is_tracked'  => (int) ($item['is_tracked'] ?? 1) === 1,
            ];
        }

        return $this->response->setJSON([
            'detail'        => $detail,
            'stock_kg'      => round($stockKg, 3),
            'as_of'         => $asOf,
            'percent_total' => round($percentTotal, 4),
            'items'         => $rows,
        ]);
    }

    /**
     * Memotong kimia yang dialokasikan untuk satu penerimaan hasil formulasi.
     * Kebutuhan tiap komponen = jumlah KG × dosis persen. Stok fisik (quantity) dan allocated dikurangi bersamaan,
     * jadi stok on hand kimia tetap sama: berkurang di kimia, bertambah sebagai rincian formulasi.
     *
     * @throws DomainException bila resep tidak lengkap atau alokasi tidak cukup
     */
    private function consumeAllocatedChemicals($db, int $warehouseId, int $periodId, int $detailId, int $quantityMilli, string $now): void
    {
        $items = $db->table(self::ITEMS_TABLE . ' i')
            ->select('i.chemical_id, i.dosage, i.dosage_unit, c.trade_name, c.part_no, c.is_tracked')
            ->join('chemicals c', 'c.id = i.chemical_id', 'left')
            ->where('i.detail_version_id', $detailId)
            // Stable lock order reduces deadlocks when different recipes share chemicals.
            ->orderBy('i.chemical_id', 'ASC')
            ->get()
            ->getResultArray();
        if ($items === []) {
            throw new DomainException('Resep formulasi belum punya komponen kimia, sehingga pemakaian kimia tidak dapat dihitung.');
        }

        foreach ($items as $item) {
            // Kimia non-tracked (mis. air) tidak punya saldo, jadi tidak dipotong.
            if ((int) ($item['is_tracked'] ?? 1) === 0) {
                continue;
            }
            if (! $this->isPercentUnit((string) $item['dosage_unit'])) {
                throw new DomainException('Komponen resep harus memakai satuan persen agar pemakaian kimia dapat dihitung.');
            }
            $label = trim((string) ($item['trade_name'] ?? '')) !== '' ? $item['trade_name'] : $item['part_no'];
            $consumeKgMilli = (int) round($quantityMilli * (float) $item['dosage'] / 100);
            if ($consumeKgMilli <= 0) {
                continue;
            }

            $stock = $db->query(
                'SELECT quantity, allocated_quantity, unit FROM chemical_warehouse_period_stocks
                 WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? FOR UPDATE',
                [$warehouseId, $periodId, (int) $item['chemical_id']]
            )->getRowArray();
            if ($stock === null) {
                throw new DomainException('Kimia ' . $label . ' belum ada di gudang periode ini.');
            }

            $factor = (float) ($db->table('chemical_unit_conversions')
                ->select('kg_factor')
                ->where('unit', (string) $stock['unit'])
                ->get()
                ->getRowArray()['kg_factor'] ?? 1);
            if (! is_finite($factor) || $factor <= 0) {
                throw new DomainException('Konversi satuan untuk kimia ' . $label . ' harus lebih besar dari nol.');
            }

            $consumeUnitMilli = (int) round($consumeKgMilli / $factor);
            $allocatedMilli = $this->quantityInMilli((string) $stock['allocated_quantity']);
            if ($allocatedMilli < $consumeUnitMilli) {
                throw new DomainException(
                    'Alokasi ' . $label . ' belum cukup: dibutuhkan ' . $this->quantityFromMilli($consumeKgMilli)
                    . ' KG, teralokasi ' . $this->quantityFromMilli((int) round($allocatedMilli * $factor)) . ' KG.'
                );
            }

            // Consume the oldest outstanding allocation details first so the per-reference
            // ledger remains equal to the aggregate allocated_quantity balance.
            $allocations = $db->query(
                'SELECT id, quantity, unit
                 FROM chemical_warehouse_period_allocations
                 WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND quantity > 0
                 ORDER BY created_at ASC, id ASC
                 FOR UPDATE',
                [$warehouseId, $periodId, (int) $item['chemical_id']]
            )->getResultArray();

            $ledgerAllocatedMilli = 0;
            foreach ($allocations as $allocation) {
                if (strtoupper((string) $allocation['unit']) !== strtoupper((string) $stock['unit'])) {
                    throw new DomainException('Satuan detail alokasi ' . $label . ' tidak sama dengan satuan saldo kimia.');
                }
                $ledgerAllocatedMilli += $this->quantityInMilli((string) $allocation['quantity']);
            }
            if ($ledgerAllocatedMilli !== $allocatedMilli) {
                throw new DomainException(
                    'Total rincian alokasi kimia ' . $label . ' tidak sama dengan saldo allocated. Rekonsiliasi alokasi sebelum produksi.'
                );
            }
            if ($ledgerAllocatedMilli < $consumeUnitMilli) {
                throw new DomainException(
                    'Rincian alokasi per referensi untuk kimia ' . $label . ' tidak mencukupi. Periksa rekonsiliasi allocated sebelum produksi.'
                );
            }

            $remainingMilli = $consumeUnitMilli;
            foreach ($allocations as $allocation) {
                if ($remainingMilli <= 0) {
                    break;
                }
                $allocationMilli = $this->quantityInMilli((string) $allocation['quantity']);
                $deductMilli = min($allocationMilli, $remainingMilli);
                if ($deductMilli <= 0) {
                    continue;
                }
                $deduct = $this->quantityFromMilli($deductMilli);
                $db->query(
                    'UPDATE chemical_warehouse_period_allocations
                     SET quantity = quantity - ?, updated_at = ?
                     WHERE id = ? AND quantity >= ?',
                    [$deduct, $now, (int) $allocation['id'], $deduct]
                );
                if ($db->affectedRows() !== 1) {
                    throw new DomainException('Detail alokasi kimia ' . $label . ' berubah saat proses produksi. Silakan ulangi transaksi.');
                }
                $remainingMilli -= $deductMilli;
            }

            if ($remainingMilli > 0) {
                throw new DomainException('Rincian alokasi kimia ' . $label . ' tidak dapat dikurangi sesuai kebutuhan produksi.');
            }

            $consume = $this->quantityFromMilli($consumeUnitMilli);
            $db->query(
                'UPDATE chemical_warehouse_period_stocks
                 SET quantity = quantity - ?, allocated_quantity = allocated_quantity - ?, updated_at = ?
                 WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ?
                   AND quantity >= ? AND allocated_quantity >= ?',
                [
                    $consume,
                    $consume,
                    $now,
                    $warehouseId,
                    $periodId,
                    (int) $item['chemical_id'],
                    $consume,
                    $consume,
                ]
            );
            if ($db->affectedRows() !== 1) {
                throw new DomainException('Saldo allocated kimia ' . $label . ' berubah saat proses produksi. Silakan ulangi transaksi.');
            }
        }
    }

    /** Pengaturan gudang Master Formulasi: id gudang yang ditetapkan untuk finishing; kosong = belum ada pengaturan. */
    private function assignedWarehouseIds(): array
    {
        return array_map('intval', (new FormulationTypeWarehouseSettingsModel())->getWarehouseIdsForType('finishing'));
    }

    private function isWarehouseAssigned(int $warehouseId, array $assignedIds): bool
    {
        return $assignedIds === [] || in_array($warehouseId, $assignedIds, true);
    }

    /**
     * Parameter server-side DataTables (paging, pencarian, urutan) dengan kolom urutan yang diizinkan.
     *
     * @return array{draw:int,start:int,length:int,search:string,orderBy:string,direction:string}
     */
    private function datatableParams(array $orderableColumns, string $defaultOrderBy, string $defaultDirection): array
    {
        $requestedLength = (int) $this->request->getPost('length');
        $searchData = $this->request->getPost('search');
        $orderData = $this->request->getPost('order');
        $order = is_array($orderData) ? ($orderData[0] ?? []) : [];
        $direction = strtolower((string) ($order['dir'] ?? $defaultDirection)) === 'desc' ? 'DESC' : 'ASC';

        return [
            'draw'      => max(0, (int) $this->request->getPost('draw')),
            'start'     => max(0, (int) $this->request->getPost('start')),
            'length'    => $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength)),
            'search'    => is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '',
            'orderBy'   => $orderableColumns[(int) ($order['column'] ?? 1)] ?? $defaultOrderBy,
            'direction' => $direction,
        ];
    }

    /**
     * Mencatat satu transaksi dan memperbarui saldo. Wajib dipanggil di dalam transaksi database.
     * $quantityMilli bertanda: opening_adjust boleh negatif; jenis lain harus positif.
     *
     * @throws DomainException bila melanggar aturan stok
     */
    private function applyMovement($db, int $warehouseId, int $periodId, int $detailId, string $movementType, int $quantityMilli, string $transactionDate, string $reference, string $note, string $now): void
    {
        $db->table(self::BALANCES_TABLE)->ignore()->insert([
            'warehouse_id'          => $warehouseId,
            'period_id'             => $periodId,
            'formulation_detail_id' => $detailId,
            'opening_quantity'      => 0,
            'quantity'              => 0,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
        $balance = $db->query(
            'SELECT opening_quantity, quantity FROM ' . self::BALANCES_TABLE
            . ' WHERE warehouse_id = ? AND period_id = ? AND formulation_detail_id = ? FOR UPDATE',
            [$warehouseId, $periodId, $detailId]
        )->getRowArray();
        if ($balance === null) {
            throw new \RuntimeException('Saldo formulasi tidak dapat dikunci.');
        }

        $openingMilli = $this->quantityInMilli((string) $balance['opening_quantity']);
        $stockMilli = $this->quantityInMilli((string) $balance['quantity']);
        $absMilli = abs($quantityMilli);

        if (in_array($movementType, self::OPENING_TYPES, true)) {
            $hasRegularMovement = $db->table(self::MOVEMENTS_TABLE)
                ->where('warehouse_id', $warehouseId)
                ->where('period_id', $periodId)
                ->where('formulation_detail_id', $detailId)
                ->whereNotIn('movement_type', self::OPENING_TYPES)
                ->countAllResults() > 0;
            if ($hasRegularMovement) {
                throw new DomainException('Saldo awal hanya dapat diubah sebelum ada transaksi stok lainnya pada periode ini.');
            }
            $openingMilli += $quantityMilli;
            $stockMilli += $quantityMilli;
            if ($openingMilli < 0 || $stockMilli < 0) {
                throw new DomainException('Saldo awal tidak boleh negatif.');
            }
        } elseif (in_array($movementType, self::INCOMING_TYPES, true)) {
            $stockMilli += $absMilli;
        } else {
            if ($stockMilli < $absMilli) {
                throw new DomainException('Stok formulasi tidak mencukupi untuk transaksi keluar.');
            }
            $stockMilli -= $absMilli;
        }
        if ($openingMilli > self::MAX_QUANTITY_MILLI || $stockMilli > self::MAX_QUANTITY_MILLI) {
            throw new DomainException('Saldo formulasi melebihi batas maksimum.');
        }

        $db->table(self::BALANCES_TABLE)
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', $periodId)
            ->where('formulation_detail_id', $detailId)
            ->update([
                'opening_quantity' => $this->quantityFromMilli($openingMilli),
                'quantity'         => $this->quantityFromMilli($stockMilli),
                'updated_at'       => $now,
            ]);
        $db->table(self::MOVEMENTS_TABLE)->insert([
            'warehouse_id'          => $warehouseId,
            'period_id'             => $periodId,
            'formulation_detail_id' => $detailId,
            'movement_type'         => $movementType,
            'transaction_date'      => $transactionDate,
            'quantity'              => $this->quantityFromMilli($quantityMilli),
            'reference'             => $reference,
            'note'                  => $note !== '' ? $note : null,
            'created_by'            => session()->get('user_id') ?: null,
            'created_at'            => $now,
        ]);
    }

    /** Validasi periode untuk saldo awal: harus periode terbuka dan pertama bagi gudang. */
    private function openingPeriod(int $warehouseId, callable $fail)
    {
        try {
            $context = $this->periodContext->get();
            if ($context['mode'] !== 'period' || $context['selected'] === null) {
                throw new DomainException('Pilih periode akuntansi terlebih dahulu.');
            }
            $period = $this->periodContext->requireWritablePeriod((string) $context['selected']['start_date']);
            $this->ensurePeriodBalances($warehouseId, $period);
            $periodWarehouse = db_connect()->table(self::PERIODS_TABLE)
                ->where('warehouse_id', $warehouseId)
                ->where('period_id', (int) $period['id'])
                ->get()
                ->getRowArray();
            if ($periodWarehouse === null || $periodWarehouse['source_period_id'] !== null) {
                throw new DomainException('Saldo awal hanya dapat diubah pada periode pertama gudang ini.');
            }

            return $period;
        } catch (DomainException $exception) {
            return $fail($exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Finishing formulation opening period initialization failed: {message}', ['message' => $exception->getMessage()]);
            return $fail('Saldo periode formulasi gagal disiapkan.');
        }
    }

    /** Filter kolom dari DataTables (dikirim dari form filter di atas tabel). */
    private function applyColumnFilters($builder, $filters): void
    {
        if (! is_array($filters)) {
            return;
        }
        foreach (['part_no' => 'd.part_no', 'group_name' => 'h.group_name', 'process_name' => 'h.process_name'] as $key => $column) {
            $value = trim((string) ($filters[$key] ?? ''));
            if ($value !== '') {
                $builder->like($column, $value);
            }
        }
        $version = filter_var($filters['version'] ?? null, FILTER_VALIDATE_INT);
        if ($version !== false && $version > 0) {
            $builder->where('d.version', $version);
        }
        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['active', 'inactive'], true)) {
            $builder->where('d.status', $status);
        }
    }

    /** Total arus masuk/keluar periode sampai tanggal as_of (atau seluruh periode bila kosong). */
    private function flowTotals(int $warehouseId, int $periodId, ?string $asOf): array
    {
        $dateSql = $asOf !== null ? ' AND transaction_date <= ' . db_connect()->escape($asOf) : '';
        $row = db_connect()->query(
            'SELECT
                COALESCE(SUM(CASE WHEN movement_type IN (\'production_in\', \'adjust_in\') THEN quantity ELSE 0 END), 0) AS incoming_total,
                COALESCE(SUM(CASE WHEN movement_type IN (\'issue\', \'adjust_out\') THEN quantity ELSE 0 END), 0) AS outgoing_total
             FROM ' . self::MOVEMENTS_TABLE . '
             WHERE warehouse_id = ? AND period_id = ?' . $dateSql,
            [$warehouseId, $periodId]
        )->getRowArray();

        return $row ?? ['incoming_total' => 0, 'outgoing_total' => 0];
    }

    /** Saldo akhir gudang: total stok periode, atau saldo awal + arus sampai tanggal as_of. */
    private function endingTotal(int $warehouseId, int $periodId, ?string $asOf): array
    {
        if ($asOf === null) {
            $row = db_connect()->query(
                'SELECT COALESCE(SUM(quantity), 0) AS ending_total FROM ' . self::BALANCES_TABLE . ' WHERE warehouse_id = ? AND period_id = ?',
                [$warehouseId, $periodId]
            )->getRowArray();

            return $row ?? ['ending_total' => 0];
        }
        $opening = db_connect()->query(
            'SELECT COALESCE(SUM(opening_quantity), 0) AS opening_total FROM ' . self::BALANCES_TABLE . ' WHERE warehouse_id = ? AND period_id = ?',
            [$warehouseId, $periodId]
        )->getRowArray();
        $flows = $this->flowTotals($warehouseId, $periodId, $asOf);

        return ['ending_total' => (float) $opening['opening_total'] + (float) $flows['incoming_total'] - (float) $flows['outgoing_total']];
    }

    /** Stok akhir (KG) satu versi formulasi pada tanggal tertentu. */
    private function stockKgFor(int $warehouseId, int $periodId, int $detailId, ?string $asOf): float
    {
        $db = db_connect();
        $balance = $db->table(self::BALANCES_TABLE)
            ->select('opening_quantity, quantity')
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', $periodId)
            ->where('formulation_detail_id', $detailId)
            ->get()->getRowArray();
        if ($asOf === null) {
            return (float) ($balance['quantity'] ?? 0);
        }
        $dateSql = ' AND transaction_date <= ' . $db->escape($asOf);
        $flow = $db->query(
            'SELECT
                COALESCE(SUM(CASE WHEN movement_type IN (\'production_in\', \'adjust_in\') THEN quantity ELSE 0 END), 0)
              - COALESCE(SUM(CASE WHEN movement_type IN (\'issue\', \'adjust_out\') THEN quantity ELSE 0 END), 0) AS net
             FROM ' . self::MOVEMENTS_TABLE . '
             WHERE warehouse_id = ? AND period_id = ? AND formulation_detail_id = ?' . $dateSql,
            [$warehouseId, $periodId, $detailId]
        )->getRowArray();

        return (float) ($balance['opening_quantity'] ?? 0) + (float) ($flow['net'] ?? 0);
    }

    /** Tanggal pembanding saldo: hanya dipakai bila berada dalam periode terpilih. */
    private function validAsOf(array $periodContext): ?string
    {
        $raw = trim((string) ($this->request->getGet('as_of') ?? $this->request->getPost('as_of') ?? ''));
        $period = $periodContext['selected'] ?? null;
        if (! $this->isValidDate($raw) || $period === null || $periodContext['mode'] !== 'period') {
            return null;
        }
        if ($raw < $period['start_date'] || $raw > $period['end_date']) {
            return null;
        }

        return $raw;
    }

    private function isPercentUnit(string $unit): bool
    {
        return in_array(mb_strtolower(trim($unit)), ['%', 'persen', 'percent'], true);
    }

    private function movementLabel(string $type): string
    {
        return [
            'opening'        => 'Saldo awal',
            'opening_adjust' => 'Koreksi saldo awal',
            'production_in'  => 'Penerimaan hasil formulasi',
            'issue'          => 'Pengeluaran formulasi',
            'adjust_in'      => 'Adjustment bertambah',
            'adjust_out'     => 'Adjustment berkurang',
        ][$type] ?? $type;
    }

    private function stockRedirect($warehouseId): string
    {
        return '/warehouse/formulation-stocks' . ($warehouseId !== false && $warehouseId > 0 ? '?warehouse_id=' . $warehouseId : '');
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
                    'warehouse_id'     => $warehouseId,
                    'period_id'        => (int) $period['id'],
                    'source_period_id' => $index > 0 ? (int) $periods[$index - 1]['id'] : null,
                    'created_by'       => session()->get('user_id') ?: null,
                    'created_at'       => date('Y-m-d H:i:s'),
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

    private function decimalOrNull($value): ?string
    {
        $text = str_replace(',', '.', trim(is_scalar($value) ? (string) $value : ''));

        return preg_match('/^-?\d{1,12}(?:\.\d{1,3})?$/', $text) === 1 ? $text : null;
    }

    private function quantityInMilli(string $quantity): int
    {
        $negative = str_starts_with($quantity, '-');
        $quantity = ltrim($quantity, '-');
        [$whole, $fraction] = array_pad(explode('.', $quantity, 2), 2, '');
        $milli = ((int) $whole * 1000) + (int) str_pad(substr($fraction, 0, 3), 3, '0');

        return $negative ? -$milli : $milli;
    }

    private function quantityFromMilli(int $quantity): string
    {
        $sign = $quantity < 0 ? '-' : '';
        $abs = abs($quantity);

        return $sign . intdiv($abs, 1000) . '.' . str_pad((string) ($abs % 1000), 3, '0', STR_PAD_LEFT);
    }

    private function postString(string $key): string
    {
        $value = $this->request->getPost($key);

        return is_scalar($value) ? (string) $value : '';
    }
}
