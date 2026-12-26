<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AccountingPeriodContext;
use DomainException;
use Modules\Accounting\Models\AccountingPeriodModel;
use Modules\Warehouse\Models\ChemicalModel;
use Modules\Warehouse\Models\ChemicalWarehouseModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class ChemicalWarehouses extends BaseController
{
    private const OPENING_IMPORT_MAX_BYTES = 5242880;
    private const OPENING_IMPORT_MAX_ROWS = 5000;
    private const OPENING_IMPORT_MAX_COLUMNS = 40;
    private const OPENING_IMPORT_BATCH_SIZE = 100;
    private const OPENING_IMPORT_FIELDS = ['part_no', 'chemical_name', 'quantity', 'unit'];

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
            'title' => 'Master Gudang',
        ]);
    }

    /**
     * Menu Stok > Stok Kimia: arahkan ke halaman stok gudang aktif pertama
     * (atau ?warehouse_id=). Halaman stok sendiri per gudang.
     */
    public function stockIndex()
    {
        $requestedId = filter_var($this->request->getGet('warehouse_id'), FILTER_VALIDATE_INT);
        $warehouse   = null;

        if ($requestedId !== false && $requestedId > 0) {
            $warehouse = $this->warehouses->find($requestedId);
        }
        $warehouse ??= $this->warehouses->where('status', 'active')->orderBy('name', 'ASC')->first();
        $warehouse ??= $this->warehouses->orderBy('name', 'ASC')->first();

        if ($warehouse === null) {
            return redirect()->to('/warehouse/chemical-warehouses')
                ->with('error', 'Belum ada gudang. Tambahkan gudang terlebih dahulu.');
        }

        return redirect()->to('/warehouse/chemical-warehouses/' . (int) $warehouse['id'] . '/stock');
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
        $orderColumns = [1 => 'code', 2 => 'name', 3 => 'location', 6 => 'status'];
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
            ->select("(SELECT GROUP_CONCAT(DISTINCT formulation_type ORDER BY formulation_type SEPARATOR ',') FROM formulation_type_warehouse_settings WHERE warehouse_id = chemical_warehouses.id) AS formulation_types", false)
            ->select('(SELECT COUNT(DISTINCT chemical_id) FROM chemical_warehouse_period_stocks WHERE warehouse_id = chemical_warehouses.id) AS chemical_total', false)
            ->select('(SELECT COUNT(DISTINCT header_id) FROM finishing_formulation_warehouse_visibility WHERE warehouse_id = chemical_warehouses.id) AS finishing_formulation_total', false)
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
            'total_allocation' => 0,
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
                . 'INNER JOIN chemicals c ON c.id = s.chemical_id AND c.is_tracked = 1 '
                . 'WHERE s.warehouse_id = ? AND s.period_id = ? AND s.opening_quantity > 0 '
                . 'ORDER BY c.trade_name ASC',
                [$warehouseId, $periodId]
            )->getResultArray();
            $summaryRow = $this->warehouses->db->query(
                'SELECT COUNT(DISTINCT s.chemical_id) AS chemical_count, '
                . 'COALESCE(SUM(s.opening_available_quantity * COALESCE(cv.kg_factor, 1)), 0) AS opening_available, '
                . 'ROUND(COALESCE(SUM((COALESCE(s.opening_available_quantity, 0) + COALESCE(s.opening_allocated_quantity, 0)) * COALESCE(cv.kg_factor, 1)), 0) + ' . $this->formulationShareKgSql($warehouseId, $periodId, '', 'fb.opening_quantity') . ', 3) AS opening_on_hand, '
                . 'COALESCE(SUM((SELECT COALESCE(SUM(m.quantity), 0) FROM chemical_stock_movements m '
                . 'WHERE m.warehouse_id = s.warehouse_id AND m.period_id = s.period_id AND m.chemical_id = s.chemical_id '
                . "AND m.movement_type IN ('in', 'external_in', 'transfer_in', 'adjust_in', 'big_warehouse_in')) * COALESCE(cv.kg_factor, 1)), 0) AS incoming, "
                . 'COALESCE(SUM((SELECT COALESCE(SUM(m.quantity), 0) FROM chemical_stock_movements m '
                . 'WHERE m.warehouse_id = s.warehouse_id AND m.period_id = s.period_id AND m.chemical_id = s.chemical_id '
                . "AND m.movement_type IN ('out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return')) * COALESCE(cv.kg_factor, 1)), 0) + " . $this->formulationIssueShareKgSql($warehouseId, $periodId) . " AS outgoing, "
                . 'ROUND(COALESCE(SUM(s.allocated_quantity * COALESCE(cv.kg_factor, 1)), 0) + ' . $this->formulationShareKgSql($warehouseId, $periodId) . ', 3) AS total_allocation, '
                . 'ROUND((COALESCE(SUM(s.quantity * COALESCE(cv.kg_factor, 1)), 0) + ' . $this->formulationShareKgSql($warehouseId, $periodId) . ') - (COALESCE(SUM(s.allocated_quantity * COALESCE(cv.kg_factor, 1)), 0) + ' . $this->formulationShareKgSql($warehouseId, $periodId) . '), 3) AS ending_available, '
                . 'ROUND(COALESCE(SUM(s.quantity * COALESCE(cv.kg_factor, 1)), 0) + ' . $this->formulationShareKgSql($warehouseId, $periodId) . ', 3) AS ending_on_hand '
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
            'warehouses'      => $this->warehouses->select('id, code, name, status')->orderBy('name', 'ASC')->findAll(),
            'chemicals'       => $this->chemicals->select('id, part_no, trade_name, usage_tags')->where('is_tracked', 1)->orderBy('trade_name')->findAll(),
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

    public function openingBalanceImport(int $warehouseId)
    {
        try {
            $context = $this->writableOpeningImportContext($warehouseId);
            $state = $this->openingImportState($warehouseId);
            if (isset($state['period_id']) && (int) $state['period_id'] !== (int) $context['period']['id']) {
                $this->discardOpeningImportFiles($warehouseId);
                return redirect()->to('/warehouse/chemical-warehouses/' . $warehouseId . '/stock')
                    ->with('error', 'Periode berubah. Unggah file saldo awal kembali untuk periode yang dipilih.');
            }
            $rows = $this->loadOpeningImportRows($warehouseId, $state);
        } catch (DomainException $exception) {
            return redirect()->to('/warehouse/chemical-warehouses/' . $warehouseId . '/stock')->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import preview could not be loaded: {message}', ['message' => $exception->getMessage()]);
            $this->discardOpeningImportFiles($warehouseId);

            return redirect()->to('/warehouse/chemical-warehouses/' . $warehouseId . '/stock')->with('error', 'Data import saldo awal tidak dapat dibaca.');
        }

        $chemicalMaps = $this->loadChemicalLookupMaps();
        $existingChemicalIds = array_map(
            'intval',
            array_column(
                $this->warehouses->db->table('chemical_warehouse_period_stocks')
                    ->select('chemical_id')
                    ->where('warehouse_id', $warehouseId)
                    ->where('period_id', (int) $context['period']['id'])
                    ->get()
                    ->getResultArray(),
                'chemical_id'
            )
        );
        $blockedChemicalIds = $this->openingImportBlockedChemicalIds(
            $warehouseId,
            (int) $context['period']['id']
        );
        $workbookPath = $this->openingImportWorkbookPath($warehouseId, $state);

        return $this->render('Modules\Warehouse\Views\chemical_opening_balance_import', [
            'title'               => 'Import Saldo Awal Kimia',
            'warehouse'           => $context['warehouse'],
            'period'              => $context['period'],
            'chemicalIdsByPartNo' => $chemicalMaps['byPartNo'],
            'chemicalIdsByName'   => $chemicalMaps['byName'],
            'chemicalNamesById'   => $chemicalMaps['namesById'],
            'chemicalPartsById'   => $chemicalMaps['partsById'],
            'existingChemicalIds' => $existingChemicalIds,
            'blockedChemicalIds'  => array_map('intval', array_keys($blockedChemicalIds)),
            'importRows'          => $rows,
            'importSheets'        => $state['sheets'] ?? [],
            'selectedSheet'       => $state['selected_sheet'] ?? null,
            'hasUploadedWorkbook' => $workbookPath !== '' && is_file($workbookPath),
            'maxRows'             => self::OPENING_IMPORT_MAX_ROWS,
            'importFields'        => self::OPENING_IMPORT_FIELDS,
            'wizardStep'          => $rows === [] ? 1 : 2,
        ]);
    }

    public function uploadOpeningBalanceImport(int $warehouseId)
    {
        try {
            $context = $this->writableOpeningImportContext($warehouseId);
        } catch (DomainException $exception) {
            return $this->jsonResponse([
                'message'  => $exception->getMessage(),
                'redirect' => $this->openingImportStockUrl($warehouseId),
            ], 422);
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import setup failed: {message}', ['message' => $exception->getMessage()]);

            return $this->jsonResponse([
                'message'  => 'Import saldo awal belum dapat disiapkan.',
                'redirect' => $this->openingImportStockUrl($warehouseId),
            ], 500);
        }

        $file = $this->request->getFile('import_file');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->jsonResponse(['message' => 'Pilih file XLS, XLSX, atau CSV yang valid.'], 422);
        }

        $extension = strtolower($file->getClientExtension());
        if (! in_array($extension, ['xls', 'xlsx', 'csv'], true)) {
            return $this->jsonResponse(['message' => 'Format file tidak didukung. Gunakan XLS, XLSX, atau CSV.'], 422);
        }
        if ($file->getSize() > self::OPENING_IMPORT_MAX_BYTES) {
            return $this->jsonResponse(['message' => 'Ukuran file maksimal 5 MB.'], 422);
        }

        $directory = $this->openingImportDirectory($warehouseId);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            return $this->jsonResponse(['message' => 'Penyimpanan sementara import tidak dapat dibuat.'], 500);
        }

        $this->discardOpeningImportFiles($warehouseId);
        $token = bin2hex(random_bytes(24));
        $path = $directory . DIRECTORY_SEPARATOR . $token . '.' . $extension;
        try {
            $file->move($directory, $token . '.' . $extension, true);
            $readerType = IOFactory::identify($path);
            $expectedReader = ['xls' => 'Xls', 'xlsx' => 'Xlsx', 'csv' => 'Csv'][$extension];
            if ($readerType !== $expectedReader) {
                unlink($path);
                return $this->jsonResponse(['message' => 'Isi file tidak sesuai dengan ekstensi file.'], 422);
            }

            $reader = IOFactory::createReader($readerType);
            $sheetNames = $reader->listWorksheetNames($path);
            if ($sheetNames === []) {
                unlink($path);
                return $this->jsonResponse(['message' => 'File tidak berisi sheet yang dapat dibaca.'], 422);
            }
        } catch (Throwable $exception) {
            if (is_file($path) && ! unlink($path)) {
                log_message('warning', 'Unable to remove invalid chemical opening import workbook.');
            }
            log_message('warning', 'Chemical opening import file could not be parsed: {message}', ['message' => $exception->getMessage()]);

            return $this->jsonResponse(['message' => 'File tidak dapat dibaca. Pastikan file XLS, XLSX, atau CSV tidak rusak.'], 422);
        }

        $sheets = array_values($sheetNames);
        session()->set($this->openingImportSessionKey($warehouseId), [
            'token'     => $token,
            'extension' => $extension,
            'sheets'    => $sheets,
            'period_id' => (int) $context['period']['id'],
        ]);

        return $this->jsonResponse([
            'message' => 'File diterima. Pilih sheet yang akan divalidasi.',
            'sheets'  => array_map(static fn (int $index, string $name): array => [
                'index' => $index,
                'name'  => $name,
            ], array_keys($sheets), $sheets),
        ]);
    }

    public function validateOpeningBalanceImportSheet(int $warehouseId)
    {
        try {
            $context = $this->writableOpeningImportContext($warehouseId);
        } catch (DomainException $exception) {
            return $this->jsonResponse([
                'message'  => $exception->getMessage(),
                'redirect' => $this->openingImportStockUrl($warehouseId),
            ], 422);
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import setup failed: {message}', ['message' => $exception->getMessage()]);

            return $this->jsonResponse([
                'message'  => 'Import saldo awal belum dapat disiapkan.',
                'redirect' => $this->openingImportStockUrl($warehouseId),
            ], 500);
        }

        $state = $this->openingImportState($warehouseId);
        if (isset($state['period_id']) && (int) $state['period_id'] !== (int) $context['period']['id']) {
            $this->discardOpeningImportFiles($warehouseId);
            return $this->jsonResponse([
                'message'  => 'Periode berubah. Unggah file saldo awal kembali untuk periode yang dipilih.',
                'redirect' => $this->openingImportStockUrl($warehouseId),
            ], 409);
        }

        $sheetIndex = filter_var($this->request->getPost('sheet_index'), FILTER_VALIDATE_INT);
        $path = $this->openingImportWorkbookPath($warehouseId, $state);
        if (
            $path === '' || ! is_file($path) || $sheetIndex === false
            || $sheetIndex < 0 || ! isset($state['sheets'][$sheetIndex])
        ) {
            return $this->jsonResponse(['message' => 'Unggah file dan pilih sheet yang valid terlebih dahulu.'], 422);
        }

        try {
            $reader = IOFactory::createReader(IOFactory::identify($path));
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly([$state['sheets'][$sheetIndex]]);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheetByName($state['sheets'][$sheetIndex]);
            if ($sheet === null) {
                throw new \UnexpectedValueException('Sheet yang dipilih tidak ditemukan.');
            }

            $highestRow = $sheet->getHighestDataRow();
            $highestColumn = $sheet->getHighestDataColumn();
            $columnCount = Coordinate::columnIndexFromString($highestColumn);
            if ($highestRow < 1 || $columnCount < 1) {
                $spreadsheet->disconnectWorksheets();
                return $this->jsonResponse(['message' => 'Sheet tidak berisi data.'], 422);
            }
            if ($highestRow > self::OPENING_IMPORT_MAX_ROWS + 1 || $columnCount > self::OPENING_IMPORT_MAX_COLUMNS) {
                $spreadsheet->disconnectWorksheets();
                return $this->jsonResponse([
                    'message' => 'Sheet melebihi batas ' . self::OPENING_IMPORT_MAX_ROWS . ' baris data atau ' . self::OPENING_IMPORT_MAX_COLUMNS . ' kolom.',
                ], 422);
            }

            $rows = $sheet->rangeToArray('A1:' . $highestColumn . $highestRow, '', true, true, false);
            $spreadsheet->disconnectWorksheets();
        } catch (Throwable $exception) {
            log_message('warning', 'Chemical opening import sheet could not be validated: {message}', ['message' => $exception->getMessage()]);

            return $this->jsonResponse(['message' => 'Sheet tidak dapat dibaca. Periksa file lalu coba kembali.'], 422);
        }

        $token = bin2hex(random_bytes(24));
        $json = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || file_put_contents($this->openingImportPreviewPath($warehouseId, $token), $json, LOCK_EX) === false) {
            return $this->jsonResponse(['message' => 'Data preview gagal disimpan.'], 500);
        }

        $previousPreviewToken = $state['preview_token'] ?? null;
        if (is_string($previousPreviewToken) && preg_match('/^[a-f0-9]{48}$/', $previousPreviewToken) === 1) {
            $previousPreviewPath = $this->openingImportPreviewPath($warehouseId, $previousPreviewToken);
            if (is_file($previousPreviewPath) && ! unlink($previousPreviewPath)) {
                log_message('warning', 'Unable to remove previous staged chemical opening import preview.');
            }
        }
        $this->discardOpeningImportJobState($warehouseId, $state);
        $state['preview_token'] = $token;
        $state['selected_sheet'] = [
            'index' => $sheetIndex,
            'name'  => $state['sheets'][$sheetIndex],
        ];
        session()->set($this->openingImportSessionKey($warehouseId), $state);

        return $this->jsonResponse([
            'message'  => 'Sheet berhasil divalidasi. Atur pemetaan kolom dan baris data.',
            'redirect' => $this->openingImportUrl($warehouseId),
        ]);
    }

    public function startOpeningBalanceImport(int $warehouseId)
    {
        try {
            $context = $this->writableOpeningImportContext($warehouseId);
            $state = $this->openingImportState($warehouseId);
            if (! isset($state['period_id']) || (int) $state['period_id'] !== (int) $context['period']['id']) {
                $this->discardOpeningImportFiles($warehouseId);
                return $this->jsonResponse([
                    'message'  => 'Periode berubah. Unggah file saldo awal kembali untuk periode yang dipilih.',
                    'redirect' => $this->openingImportStockUrl($warehouseId),
                ], 409);
            }
            $rows = $this->loadOpeningImportRows($warehouseId, $state);
        } catch (DomainException $exception) {
            return $this->jsonResponse([
                'message'  => $exception->getMessage(),
                'redirect' => $this->openingImportStockUrl($warehouseId),
            ], 422);
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import could not be prepared: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'Data preview rusak atau tidak dapat dibaca. Unggah file kembali.'], 422);
        }

        if ($rows === []) {
            return $this->jsonResponse(['message' => 'Preview import tidak tersedia. Unggah dan validasi sheet kembali.'], 422);
        }

        try {
            $payload = $this->parseOpeningImportPayload($rows);
        } catch (\InvalidArgumentException $exception) {
            return $this->jsonResponse(['message' => $exception->getMessage()], 422);
        }

        $job = [
            'period_id'         => (int) $context['period']['id'],
            'row_numbers'       => $payload['row_numbers'],
            'mapping'           => $payload['mapping'],
            'overrides'         => $payload['overrides'],
            'start_row'         => $payload['start_row'],
            'offset'            => 0,
            'imported_count'    => 0,
            'skipped_unknown'   => 0,
            'skipped_duplicate' => 0,
            'skipped_invalid'   => 0,
            'skipped_conflict'  => 0,
        ];

        $this->discardOpeningImportJobState($warehouseId, $state);
        $token = bin2hex(random_bytes(24));
        try {
            $jobJson = json_encode($job, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import job could not be encoded: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'Status import tidak dapat disiapkan.'], 500);
        }
        if (file_put_contents($this->openingImportJobPath($warehouseId, $token), $jobJson, LOCK_EX) === false) {
            return $this->jsonResponse(['message' => 'Status import sementara gagal disimpan.'], 500);
        }

        $state['job_token'] = $token;
        session()->set($this->openingImportSessionKey($warehouseId), $state);

        return $this->jsonResponse([
            'message' => 'Validasi server selesai. Import dimulai.',
            'total'   => count($job['row_numbers']),
        ]);
    }

    public function processOpeningBalanceImportBatch(int $warehouseId)
    {
        try {
            $context = $this->writableOpeningImportContext($warehouseId);
            $state = $this->openingImportState($warehouseId);
            if (! isset($state['period_id']) || (int) $state['period_id'] !== (int) $context['period']['id']) {
                $this->discardOpeningImportFiles($warehouseId);
                return $this->jsonResponse([
                    'message'  => 'Periode berubah. Unggah file saldo awal kembali untuk periode yang dipilih.',
                    'redirect' => $this->openingImportStockUrl($warehouseId),
                ], 409);
            }
        } catch (DomainException $exception) {
            return $this->jsonResponse([
                'message'  => $exception->getMessage(),
                'redirect' => $this->openingImportStockUrl($warehouseId),
            ], 422);
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import batch setup failed: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'Import saldo awal belum dapat dilanjutkan.'], 500);
        }

        $token = $state['job_token'] ?? null;
        if (! is_string($token) || preg_match('/^[a-f0-9]{48}$/', $token) !== 1) {
            return $this->jsonResponse(['message' => 'Sesi import tidak tersedia. Mulai proses import kembali.'], 409);
        }

        $jobPath = $this->openingImportJobPath($warehouseId, $token);
        if (! is_file($jobPath)) {
            return $this->jsonResponse(['message' => 'Status import tidak ditemukan. Mulai proses import kembali.'], 409);
        }

        try {
            $job = json_decode((string) file_get_contents($jobPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import job could not be read: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'Status import rusak atau tidak dapat dibaca.'], 500);
        }

        if (! $this->isValidOpeningImportJob($job, (int) $context['period']['id'])) {
            return $this->jsonResponse(['message' => 'Status import tidak valid.'], 500);
        }

        try {
            $rows = $this->loadOpeningImportRows($warehouseId, $state);
            if ($rows === []) {
                throw new \UnexpectedValueException('Data preview import tidak ditemukan.');
            }
            $batchRows = array_slice($job['row_numbers'], (int) $job['offset'], self::OPENING_IMPORT_BATCH_SIZE);
            foreach ($batchRows as $rowNumber) {
                if (! isset($rows[$rowNumber - 1]) || ! is_array($rows[$rowNumber - 1])) {
                    throw new \UnexpectedValueException('Baris import tidak ditemukan pada preview.');
                }
            }

            $chemicalMaps = $this->loadChemicalLookupMaps();
            $prepared = $this->prepareOpeningImportRecords(
                $rows,
                $batchRows,
                $job['mapping'],
                $job['overrides'],
                $chemicalMaps
            );
            $persisted = $this->filterAndPersistOpeningImportRecords(
                $warehouseId,
                $context['period'],
                $prepared['records']
            );
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import batch failed: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse([
                'message'       => 'Batch import saldo awal gagal. Data pada batch sebelumnya tetap tersimpan.',
                'importedCount' => (int) ($job['imported_count'] ?? 0),
                'processed'     => (int) ($job['offset'] ?? 0),
                'total'         => count($job['row_numbers']),
            ], 500);
        }

        $job['offset'] += count($batchRows);
        $job['imported_count'] += $persisted['imported_count'];
        $job['skipped_unknown'] += $prepared['skipped_unknown'];
        $job['skipped_duplicate'] += $prepared['skipped_duplicate'] + $persisted['skipped_duplicate'];
        $job['skipped_invalid'] += $prepared['skipped_invalid'];
        $job['skipped_conflict'] += $persisted['skipped_conflict'];
        $total = count($job['row_numbers']);
        $done = $job['offset'] >= $total;

        if (! $done) {
            try {
                $jobJson = json_encode($job, JSON_THROW_ON_ERROR);
            } catch (Throwable $exception) {
                log_message('error', 'Chemical opening import progress could not be encoded: {message}', ['message' => $exception->getMessage()]);
                return $this->jsonResponse(['message' => 'Progres import tidak dapat disimpan.'], 500);
            }
            if (file_put_contents($jobPath, $jobJson, LOCK_EX) === false) {
                return $this->jsonResponse(['message' => 'Progres import gagal disimpan. Import dapat melanjutkan dari batch sebelumnya.'], 500);
            }

            return $this->jsonResponse([
                'done'          => false,
                'processed'     => $job['offset'],
                'total'         => $total,
                'importedCount' => $job['imported_count'],
            ]);
        }

        $summary = [
            'done'             => true,
            'processed'        => $total,
            'total'            => $total,
            'importedCount'    => $job['imported_count'],
            'skippedUnknown'   => $job['skipped_unknown'],
            'skippedDuplicate' => $job['skipped_duplicate'],
            'skippedInvalid'   => $job['skipped_invalid'],
            'skippedConflict'  => $job['skipped_conflict'],
        ];
        $this->discardOpeningImportFiles($warehouseId);
        $flashType = $summary['importedCount'] > 0 ? 'success' : 'warning';
        session()->setFlashdata(
            $flashType,
            "Import saldo awal selesai. Berhasil: {$summary['importedCount']}; bahan tidak ditemukan: {$summary['skippedUnknown']}; duplikat: {$summary['skippedDuplicate']}; baris tidak valid: {$summary['skippedInvalid']}; terhalang transaksi/alokasi: {$summary['skippedConflict']}."
        );

        return $this->jsonResponse($summary + ['redirect' => $this->openingImportStockUrl($warehouseId)]);
    }

    public function commitOpeningBalanceImport(int $warehouseId)
    {
        try {
            $context = $this->writableOpeningImportContext($warehouseId);
            $state = $this->openingImportState($warehouseId);
            if (! isset($state['period_id']) || (int) $state['period_id'] !== (int) $context['period']['id']) {
                throw new DomainException('Periode berubah. Unggah file saldo awal kembali untuk periode yang dipilih.');
            }
            $rows = $this->loadOpeningImportRows($warehouseId, $state);
        } catch (DomainException $exception) {
            return redirect()->to('/warehouse/chemical-warehouses/' . $warehouseId . '/stock')->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening import could not be committed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/warehouse/chemical-warehouses/' . $warehouseId . '/opening-balances/import')
                ->with('error', 'Data preview tidak dapat dibaca. Unggah file kembali.');
        }

        if ($rows === []) {
            return redirect()->back()->with('error', 'Sesi import tidak tersedia. Unggah dan validasi sheet kembali.');
        }

        try {
            $payload = $this->parseOpeningImportPayload($rows);
        } catch (\InvalidArgumentException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        $chemicalMaps = $this->loadChemicalLookupMaps();
        $prepared = $this->prepareOpeningImportRecords(
            $rows,
            $payload['row_numbers'],
            $payload['mapping'],
            $payload['overrides'],
            $chemicalMaps
        );
        $skippedUnknown = $prepared['skipped_unknown'];
        $skippedDuplicate = $prepared['skipped_duplicate'];
        $skippedInvalid = $prepared['skipped_invalid'];

        if ($prepared['records'] === []) {
            return redirect()->back()->with(
                'error',
                "Tidak ada baris valid untuk diimpor. Tidak ditemukan: {$skippedUnknown}; duplikat: {$skippedDuplicate}; tidak valid: {$skippedInvalid}."
            );
        }

        try {
            $persisted = $this->filterAndPersistOpeningImportRecords(
                $warehouseId,
                $context['period'],
                $prepared['records']
            );
        } catch (Throwable $exception) {
            log_message('error', 'Chemical opening balance import failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Import saldo awal gagal. Tidak ada perubahan yang disimpan.');
        }

        $skippedDuplicate += $persisted['skipped_duplicate'];
        $skippedConflict = $persisted['skipped_conflict'];
        $importedCount = $persisted['imported_count'];

        if ($importedCount === 0) {
            if ($skippedConflict > 0) {
                return redirect()->back()->with('error', "Tidak ada baris yang dapat diimpor karena sudah memiliki transaksi atau alokasi periode berikutnya. Dilewati: {$skippedConflict}.");
            }
            return redirect()->back()->with('error', "Tidak ada bahan baru untuk diimpor. Duplikat saldo yang sudah tercatat: {$skippedDuplicate}.");
        }

        $this->discardOpeningImportFiles($warehouseId);

        return redirect()->to('/warehouse/chemical-warehouses/' . $warehouseId . '/stock')->with(
            'success',
            "Import saldo awal selesai. Berhasil: {$importedCount}; bahan tidak ditemukan: {$skippedUnknown}; duplikat: {$skippedDuplicate}; baris tidak valid: {$skippedInvalid}; terhalang transaksi/alokasi: {$skippedConflict}."
        );
    }

    public function discardOpeningBalanceImport(int $warehouseId)
    {
        $this->discardOpeningImportFiles($warehouseId);
        if ($this->request->isAJAX()) {
            session()->setFlashdata('info', 'File import saldo awal dibatalkan.');
            return $this->jsonResponse([
                'message'  => 'File import saldo awal dibatalkan.',
                'redirect' => $this->openingImportStockUrl($warehouseId),
            ]);
        }

        return redirect()->to('/warehouse/chemical-warehouses/' . $warehouseId . '/stock')
            ->with('info', 'File import saldo awal dibatalkan.');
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
            5 => 'opening_quantity',
            6 => 'total_incoming',
            7 => 'total_outgoing',
            8 => 'allocated_quantity',
            9 => 'available_quantity',
            10 => 'on_hand_quantity',
        ];
        $orderBy = $orderColumns[$orderColumn] ?? 'chemicals.trade_name';
        $db = $this->warehouses->db;
        $builder = $db->table('chemical_warehouse_period_stocks')
            ->join('chemicals', 'chemicals.id = chemical_warehouse_period_stocks.chemical_id AND chemicals.is_tracked = 1')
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
            . 'ROUND(COALESCE(chemical_warehouse_period_stocks.opening_available_quantity, 0) + COALESCE(chemical_warehouse_period_stocks.opening_allocated_quantity, 0) + ' . $this->formulationShareUnitSql($warehouseId, $periodId, 'fb.opening_quantity') . ', 3) AS opening_quantity, chemical_warehouse_period_stocks.opening_available_quantity, '
            . 'ROUND(chemical_warehouse_period_stocks.allocated_quantity + ' . $this->formulationShareUnitSql($warehouseId, $periodId) . ', 3) AS allocated_quantity, '
            . 'ROUND((chemical_warehouse_period_stocks.quantity + ' . $this->formulationShareUnitSql($warehouseId, $periodId) . ') - (chemical_warehouse_period_stocks.allocated_quantity + ' . $this->formulationShareUnitSql($warehouseId, $periodId) . '), 3) AS available_quantity, '
            . 'ROUND(chemical_warehouse_period_stocks.quantity + ' . $this->formulationShareUnitSql($warehouseId, $periodId) . ', 3) AS on_hand_quantity, '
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
            . "AND m.movement_type IN ('out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return')) + " . $this->formulationIssueShareUnitSql($warehouseId, $periodId) . " AS total_outgoing",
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
        if (in_array($movementType, ['allocate', 'release'], true) && $reference === '') {
            return redirect()->to($redirect)->withInput()->with('error', 'Referensi resep/dokumen wajib diisi untuk alokasi dan pengembalian allocated.');
        }
        if (in_array($movementType, ['transfer_in', 'transfer_out'], true)
            && ($counterpartWarehouseId === false || $counterpartWarehouseId < 1 || $counterpartWarehouseId === $warehouseId)) {
            return redirect()->to($redirect)->withInput()->with('error', 'Pilih gudang lain sebagai pasangan transfer.');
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

            // Pada periode pertama, allocated boleh dimasukkan langsung sebagai saldo awal
            // kimia yang sudah berada di stok formulasi. Periode berikutnya tetap carry-forward.
            $postedAllocated = trim($this->postString('allocated_quantity'));
            if ($postedAllocated !== '') {
                if (preg_match('/^\d{1,15}(?:\.\d{1,3})?$/', $postedAllocated) !== 1) {
                    throw new DomainException('Saldo awal Allocated harus berupa angka nol atau lebih dengan maksimal tiga desimal.');
                }
                $postedAllocatedMilli = $this->quantityInMilli($postedAllocated);
                if ($allocations !== []) {
                    $existingAllocatedMilli = array_sum(array_map(
                        fn (string $value): int => $this->quantityInMilli($value),
                        array_values($allocations)
                    ));
                    if ($postedAllocatedMilli !== $existingAllocatedMilli) {
                        throw new DomainException('Saldo Allocated sudah memiliki rincian alokasi. Ubah melalui proses alokasi/release agar referensi tidak hilang.');
                    }
                } elseif ($postedAllocatedMilli > 0) {
                    $allocations = ['SALDO_AWAL_FORMULASI' => $this->quantityFromMilli($postedAllocatedMilli)];
                }
                $allocatedMilli = $postedAllocatedMilli;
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
            $this->replaceOpeningAllocationDetails(
                $warehouseId,
                $period,
                $chemicalId,
                $allocations,
                $unit,
                'Saldo awal allocated kimia pada stok formulasi'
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
        } catch (DomainException $exception) {
            if ($transactionStarted) {
                $db->transRollback();
            }

            return redirect()->to($redirect)->withInput()->with('error', $exception->getMessage());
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
                                'production_batch_process_id' => $allocation['production_batch_process_id'] ?? null,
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
                                null,
                                $allocation['production_batch_process_id'] === null ? null : (int) $allocation['production_batch_process_id']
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
        ?int $counterpartWarehouseId,
        string $reference
    ): void {
        $db = $this->warehouses->db;
        if (in_array($movementType, ['in', 'external_in', 'transfer_in', 'adjust_in', 'big_warehouse_in'], true)) {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks SET quantity = quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity + ? >= allocated_quantity',
                [$quantity, $warehouseId, $periodId, $chemicalId, $unit, $quantity]
            );
            $this->assertStockUpdated($db, 'Saldo stok bahan kimia tidak ditemukan, satuannya berubah, atau tidak dapat menampung alokasi.');
        } elseif (in_array($movementType, ['out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return'], true)) {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks SET quantity = quantity - ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity - allocated_quantity >= ?',
                [$quantity, $warehouseId, $periodId, $chemicalId, $unit, $quantity]
            );
            $this->assertStockUpdated($db, 'Available tidak mencukupi untuk menerapkan perubahan transaksi.');
        }

        if ($movementType === 'allocate') {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET allocated_quantity = allocated_quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity - allocated_quantity >= ?',
                [$quantity, $warehouseId, $periodId, $chemicalId, $unit, $quantity]
            );
            $this->assertStockUpdated($db, 'Available tidak mencukupi untuk menerapkan alokasi.');
            $this->adjustAllocation($warehouseId, $periodId, $chemicalId, $reference, $quantity, $unit, true);
        } elseif ($movementType === 'release') {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET allocated_quantity = allocated_quantity - ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND allocated_quantity >= ?',
                [$quantity, $warehouseId, $periodId, $chemicalId, $unit, $quantity]
            );
            $this->assertStockUpdated($db, 'Jumlah allocated tidak mencukupi untuk menerapkan pengembalian.');
            $this->adjustAllocation($warehouseId, $periodId, $chemicalId, $reference, $quantity, $unit, false);
        }

        if ($counterpartWarehouseId !== null && in_array($movementType, ['transfer_in', 'transfer_out'], true)) {
            if ($movementType === 'transfer_out') {
                $db->query(
                    'UPDATE chemical_warehouse_period_stocks SET quantity = quantity + ?, updated_at = NOW() '
                    . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity + ? >= allocated_quantity',
                    [$quantity, $counterpartWarehouseId, $periodId, $chemicalId, $unit, $quantity]
                );
            } else {
                $db->query(
                    'UPDATE chemical_warehouse_period_stocks SET quantity = quantity - ?, updated_at = NOW() '
                    . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity - allocated_quantity >= ?',
                    [$quantity, $counterpartWarehouseId, $periodId, $chemicalId, $unit, $quantity]
                );
            }
            $this->assertStockUpdated($db, 'Saldo gudang pasangan tidak mencukupi untuk menerapkan transfer.');
        }
    }

    private function reverseMovement(
        int $warehouseId,
        int $chemicalId,
        int $periodId,
        string $movementType,
        string $quantity,
        string $unit,
        ?int $counterpartWarehouseId,
        string $reference,
        bool $allowTemporaryInvalidStock = false
    ): void {
        $db = $this->warehouses->db;
        if (in_array($movementType, ['in', 'external_in', 'transfer_in', 'adjust_in', 'big_warehouse_in'], true)) {
            $stockConstraint = $allowTemporaryInvalidStock
                ? 'quantity >= ?'
                : 'quantity - allocated_quantity >= ?';
            $db->query(
                'UPDATE chemical_warehouse_period_stocks SET quantity = quantity - ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND ' . $stockConstraint,
                [$quantity, $warehouseId, $periodId, $chemicalId, $unit, $quantity]
            );
            $this->assertStockUpdated($db, 'Transaksi tidak dapat dibatalkan karena stok tidak mencukupi atau sudah dialokasikan.');
        } elseif (in_array($movementType, ['out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return'], true)) {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks SET quantity = quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ?',
                [$quantity, $warehouseId, $periodId, $chemicalId, $unit]
            );
            $this->assertStockUpdated($db, 'Saldo stok bahan kimia tidak ditemukan atau satuannya berubah.');
        }

        if ($movementType === 'allocate') {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET allocated_quantity = allocated_quantity - ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND allocated_quantity >= ?',
                [$quantity, $warehouseId, $periodId, $chemicalId, $unit, $quantity]
            );
            $this->assertStockUpdated($db, 'Alokasi tidak dapat dibatalkan karena jumlah allocated sudah berubah.');
            $this->adjustAllocation($warehouseId, $periodId, $chemicalId, $reference, $quantity, $unit, false);
        } elseif ($movementType === 'release') {
            $db->query(
                'UPDATE chemical_warehouse_period_stocks '
                . 'SET allocated_quantity = allocated_quantity + ?, updated_at = NOW() '
                . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND quantity - allocated_quantity >= ?',
                [$quantity, $warehouseId, $periodId, $chemicalId, $unit, $quantity]
            );
            $this->assertStockUpdated($db, 'Pengembalian allocated tidak dapat dibatalkan karena Available sudah digunakan.');
            $this->adjustAllocation($warehouseId, $periodId, $chemicalId, $reference, $quantity, $unit, true);
        }

        if ($counterpartWarehouseId !== null && in_array($movementType, ['transfer_in', 'transfer_out'], true)) {
            if ($movementType === 'transfer_out') {
                $stockConstraint = $allowTemporaryInvalidStock
                    ? 'quantity >= ?'
                    : 'quantity - allocated_quantity >= ?';
                $db->query(
                    'UPDATE chemical_warehouse_period_stocks SET quantity = quantity - ?, updated_at = NOW() '
                    . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ? AND ' . $stockConstraint,
                    [$quantity, $counterpartWarehouseId, $periodId, $chemicalId, $unit, $quantity]
                );
            } else {
                $db->query(
                    'UPDATE chemical_warehouse_period_stocks SET quantity = quantity + ?, updated_at = NOW() '
                    . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND unit = ?',
                    [$quantity, $counterpartWarehouseId, $periodId, $chemicalId, $unit]
                );
            }
            $this->assertStockUpdated($db, 'Transfer tidak dapat dibatalkan karena stok di gudang pasangan sudah digunakan.');
        }
    }

    private function adjustAllocation(
        int $warehouseId,
        int $periodId,
        int $chemicalId,
        string $reference,
        string $quantity,
        string $unit,
        bool $add
    ): void {
        $reference = trim($reference);

        $db = $this->warehouses->db;
        $allocation = $db->query(
            'SELECT id, unit FROM chemical_warehouse_period_allocations '
            . 'WHERE warehouse_id = ? AND period_id = ? AND chemical_id = ? AND formulation_reference = ? FOR UPDATE',
            [$warehouseId, $periodId, $chemicalId, $reference]
        )->getRowArray();

        if ($add) {
            if ($allocation === null) {
                $db->table('chemical_warehouse_period_allocations')->insert([
                    'warehouse_id'          => $warehouseId,
                    'period_id'             => $periodId,
                    'chemical_id'           => $chemicalId,
                    'formulation_reference' => $reference,
                    'opening_quantity'      => 0,
                    'quantity'              => $quantity,
                    'unit'                  => $unit,
                    'created_at'            => date('Y-m-d H:i:s'),
                    'updated_at'            => date('Y-m-d H:i:s'),
                ]);
                $this->assertStockUpdated($db, 'Detail alokasi gagal disimpan.');
                return;
            }
            if (strtoupper((string) $allocation['unit']) !== strtoupper($unit)) {
                throw new DomainException('Satuan allocated harus sama dengan satuan stok bahan kimia.');
            }
            $db->query(
                'UPDATE chemical_warehouse_period_allocations SET quantity = quantity + ?, updated_at = NOW() WHERE id = ?',
                [$quantity, (int) $allocation['id']]
            );
        } else {
            if ($allocation === null || strtoupper((string) $allocation['unit']) !== strtoupper($unit)) {
                throw new DomainException('Detail alokasi tidak ditemukan atau satuannya berubah.');
            }
            $db->query(
                'UPDATE chemical_warehouse_period_allocations SET quantity = quantity - ?, updated_at = NOW() WHERE id = ? AND quantity >= ?',
                [$quantity, (int) $allocation['id'], $quantity]
            );
            $this->assertStockUpdated($db, 'Jumlah melebihi alokasi pada referensi ini.');
        }
        $this->assertStockUpdated($db, 'Detail alokasi gagal diperbarui.');
    }

    private function assertStockUpdated(\CodeIgniter\Database\BaseConnection $db, string $message): void
    {
        if ($db->affectedRows() !== 1) {
            throw new DomainException($message);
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
        ?string $batchNumber = null,
        ?int $productionBatchProcessId = null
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
            'production_batch_process_id' => $productionBatchProcessId,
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

    private function getCounterpartTransferMovement(array $movement): ?array
    {
        if (! in_array($movement['movement_type'] ?? null, ['transfer_in', 'transfer_out'], true)
            || empty($movement['movement_group_id'])
            || empty($movement['counterpart_warehouse_id'])) {
            return null;
        }

        $pairedType = $movement['movement_type'] === 'transfer_out' ? 'transfer_in' : 'transfer_out';
        $pairedMovement = $this->warehouses->db->table('chemical_stock_movements')
            ->where('movement_group_id', $movement['movement_group_id'])
            ->where('warehouse_id', (int) $movement['counterpart_warehouse_id'])
            ->where('counterpart_warehouse_id', (int) $movement['warehouse_id'])
            ->where('period_id', (int) $movement['period_id'])
            ->where('chemical_id', (int) $movement['chemical_id'])
            ->where('movement_type', $pairedType)
            ->get()
            ->getRowArray();

        if ($pairedMovement === null
            || (string) $pairedMovement['quantity'] !== (string) $movement['quantity']
            || strtoupper((string) $pairedMovement['unit']) !== strtoupper((string) $movement['unit'])) {
            return null;
        }

        return $pairedMovement;
    }

    /**
     * Lock the movement and its transfer counterpart in deterministic ID order.
     * This prevents concurrent edit/delete requests from reversing one movement twice.
     *
     * @return array<int, array<string, mixed>>
     */
    private function lockMovementRows(int $movementId, ?int $pairedMovementId): array
    {
        $ids = array_values(array_unique(array_filter(
            [$movementId, $pairedMovementId],
            static fn ($id): bool => $id !== null && $id > 0
        )));
        sort($ids, SORT_NUMERIC);

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->warehouses->db->query(
            'SELECT * FROM chemical_stock_movements WHERE id IN (' . $placeholders . ') ORDER BY id ASC FOR UPDATE',
            $ids
        )->getResultArray();

        $locked = [];
        foreach ($rows as $row) {
            $locked[(int) $row['id']] = $row;
        }

        return $locked;
    }

    private function movementSnapshotMatches(array $current, array $snapshot): bool
    {
        foreach ([
            'id',
            'warehouse_id',
            'period_id',
            'chemical_id',
            'movement_type',
            'quantity',
            'unit',
            'reference',
            'movement_group_id',
            'counterpart_warehouse_id',
        ] as $field) {
            if ((string) ($current[$field] ?? '') !== (string) ($snapshot[$field] ?? '')) {
                return false;
            }
        }

        return true;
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

        if (! $movement || ! empty($movement['production_batch_process_id']) || in_array($movement['movement_type'], ['opening', 'opening_allocate'], true)) {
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

        if (! $oldMovement || ! empty($oldMovement['production_batch_process_id']) || in_array($oldMovement['movement_type'], ['opening', 'opening_allocate'], true)) {
            return redirect()->back()->with('error', 'Transaksi tidak ditemukan atau tidak dapat diedit.');
        }

        $validationData = $this->request->getPost();
        $postedItems = $validationData['items'] ?? null;
        if (is_array($postedItems) && $postedItems !== []) {
            if (count($postedItems) !== 1) {
                return redirect()->back()->with('error', 'Edit transaksi hanya menerima satu baris kimia.');
            }
            $postedItem = reset($postedItems);
            if (! is_array($postedItem)) {
                return redirect()->back()->with('error', 'Baris transaksi yang diedit tidak valid.');
            }

            $postedChemicalId = filter_var($postedItem['chemical_id'] ?? null, FILTER_VALIDATE_INT);
            if ($postedChemicalId !== false && $postedChemicalId !== (int) $oldMovement['chemical_id']) {
                return redirect()->back()->with('error', 'Bahan kimia pada transaksi yang diedit tidak dapat diganti.');
            }
            if (isset($postedItem['unit']) && strtoupper(trim((string) $postedItem['unit'])) !== strtoupper((string) $oldMovement['unit'])) {
                return redirect()->back()->with('error', 'Satuan transaksi yang diedit tidak dapat diganti.');
            }

            foreach (['quantity', 'usage_category', 'expired_date', 'batch_number'] as $field) {
                if (isset($postedItem[$field]) && is_string($postedItem[$field])) {
                    $validationData[$field] = trim($postedItem[$field]);
                }
            }
        }

        $quantity = (string) ($validationData['quantity'] ?? '');
        if (str_contains($quantity, ',')) {
            if (preg_match('/^(?:\d+|\d{1,3}(?:\.\d{3})+),\d{1,3}$/', $quantity) !== 1) {
                return redirect()->back()->withInput()->with('error', 'Format jumlah tidak valid. Gunakan format angka yang benar.');
            }
            $quantity = str_replace(',', '.', str_replace('.', '', $quantity));
        } elseif (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $quantity) === 1) {
            $quantity = str_replace('.', '', $quantity);
        }
        $validationData['quantity'] = $quantity;

        $rules = [
            'quantity'   => 'required|regex_match[/^\d+(\.\d{1,3})?$/]|greater_than[0]',
            'reference'  => 'permit_empty|max_length[100]',
            'note'       => 'permit_empty|max_length[2000]',
            'usage_category' => 'permit_empty|max_length[100]',
            'expired_date'   => 'permit_empty|valid_date[Y-m-d]',
            'batch_number'   => 'permit_empty|max_length[100]',
        ];

        if (! $this->validateData($validationData, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $newQuantity = (string) $validationData['quantity'];
        $reference = trim((string) ($validationData['reference'] ?? ''));
        if (in_array($oldMovement['movement_type'], ['allocate', 'release'], true) && $reference === '') {
            return redirect()->back()->withInput()->with('error', 'Referensi resep/dokumen wajib diisi untuk alokasi dan pengembalian allocated.');
        }
        $note = trim((string) ($validationData['note'] ?? ''));
        $usageCategory = trim((string) ($validationData['usage_category'] ?? ''));
        $expiredDate = trim((string) ($validationData['expired_date'] ?? ''));
        $batchNumber = trim((string) ($validationData['batch_number'] ?? ''));

        $pairedMovement = $this->getCounterpartTransferMovement($oldMovement);
        if (in_array($oldMovement['movement_type'], ['transfer_in', 'transfer_out'], true) && $pairedMovement === null) {
            return redirect()->back()->with('error', 'Pasangan transaksi transfer tidak ditemukan; perubahan dibatalkan.');
        }

        try {
            $db->transBegin();
            $lockedRows = $this->lockMovementRows($movementId, $pairedMovement === null ? null : (int) $pairedMovement['id']);
            $lockedMovement = $lockedRows[$movementId] ?? null;
            if ($lockedMovement === null || ! $this->movementSnapshotMatches($lockedMovement, $oldMovement)) {
                throw new DomainException('Transaksi sudah berubah oleh pengguna lain. Muat ulang riwayat stok.');
            }
            $oldMovement = $lockedMovement;

            if ($pairedMovement !== null) {
                $lockedPair = $lockedRows[(int) $pairedMovement['id']] ?? null;
                if ($lockedPair === null || ! $this->movementSnapshotMatches($lockedPair, $pairedMovement)) {
                    throw new DomainException('Pasangan transfer sudah berubah. Muat ulang riwayat stok.');
                }
                $pairedMovement = $lockedPair;
            }

            $counterpartWarehouseId = isset($oldMovement['counterpart_warehouse_id'])
                ? (int) $oldMovement['counterpart_warehouse_id']
                : null;

            $this->reverseMovement(
                $warehouseId,
                (int) $oldMovement['chemical_id'],
                (int) $context['selected']['id'],
                (string) $oldMovement['movement_type'],
                (string) $oldMovement['quantity'],
                (string) $oldMovement['unit'],
                $counterpartWarehouseId,
                (string) ($oldMovement['reference'] ?? ''),
                true
            );
            $this->applyMovement(
                $warehouseId,
                (int) $oldMovement['chemical_id'],
                (int) $context['selected']['id'],
                (string) $oldMovement['movement_type'],
                $newQuantity,
                (string) $oldMovement['unit'],
                $counterpartWarehouseId,
                $reference
            );

            $updatedData = [
                'quantity'       => $newQuantity,
                'reference'      => $reference !== '' ? $reference : null,
                'note'           => $note !== '' ? $note : null,
                'usage_category' => $usageCategory !== '' ? $usageCategory : null,
                'expired_date'   => $expiredDate !== '' ? $expiredDate : null,
                'batch_number'   => $batchNumber !== '' ? $batchNumber : null,
            ];
            $db->table('chemical_stock_movements')->where('id', $movementId)->update($updatedData);
            if ($pairedMovement !== null) {
                $db->table('chemical_stock_movements')
                    ->where('id', (int) $pairedMovement['id'])
                    ->update($updatedData);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak perubahan transaksi stok.');
            }
            $db->transCommit();
        } catch (DomainException $exception) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Chemical stock movement update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Gagal mengubah transaksi. Periksa stok dan coba kembali.');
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
        if (! empty($movement['production_batch_process_id'])) {
            return redirect()->back()->with('error', 'Alokasi proses hanya dapat diubah melalui menu Chemical Allocation per Process agar saldo dan jejak proses tetap konsisten.');
        }

        // Tidak bisa delete opening balance
        if (in_array($movement['movement_type'], ['opening', 'opening_allocate'], true)) {
            return redirect()->back()->with('error', 'Saldo awal tidak dapat dihapus melalui riwayat transaksi.');
        }

        $pairedMovement = $this->getCounterpartTransferMovement($movement);
        if (in_array($movement['movement_type'], ['transfer_in', 'transfer_out'], true) && $pairedMovement === null) {
            return redirect()->back()->with('error', 'Pasangan transaksi transfer tidak ditemukan; penghapusan dibatalkan.');
        }

        try {
            $db->transBegin();
            $lockedRows = $this->lockMovementRows($movementId, $pairedMovement === null ? null : (int) $pairedMovement['id']);
            $lockedMovement = $lockedRows[$movementId] ?? null;
            if ($lockedMovement === null || ! $this->movementSnapshotMatches($lockedMovement, $movement)) {
                throw new DomainException('Transaksi sudah berubah oleh pengguna lain. Muat ulang riwayat stok.');
            }
            $movement = $lockedMovement;

            if ($pairedMovement !== null) {
                $lockedPair = $lockedRows[(int) $pairedMovement['id']] ?? null;
                if ($lockedPair === null || ! $this->movementSnapshotMatches($lockedPair, $pairedMovement)) {
                    throw new DomainException('Pasangan transfer sudah berubah. Muat ulang riwayat stok.');
                }
                $pairedMovement = $lockedPair;
            }

            $this->reverseMovement(
                $warehouseId,
                (int) $movement['chemical_id'],
                (int) $context['selected']['id'],
                (string) $movement['movement_type'],
                (string) $movement['quantity'],
                (string) $movement['unit'],
                isset($movement['counterpart_warehouse_id']) ? (int) $movement['counterpart_warehouse_id'] : null,
                (string) ($movement['reference'] ?? '')
            );
            $db->table('chemical_stock_movements')->delete(['id' => $movementId]);
            if ($pairedMovement !== null) {
                $db->table('chemical_stock_movements')->delete(['id' => (int) $pairedMovement['id']]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penghapusan transaksi stok.');
            }
            $db->transCommit();
        } catch (DomainException $exception) {
            $db->transRollback();
            return redirect()->back()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Chemical stock movement deletion failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Gagal menghapus transaksi. Periksa saldo stok dan coba kembali.');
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

    /**
     * @return array{warehouse: array, period: array}
     */
    private function writableOpeningImportContext(int $warehouseId): array
    {
        $warehouse = $this->warehouses->find($warehouseId);
        if (! $warehouse) {
            throw new DomainException('Gudang kimia tidak ditemukan.');
        }
        if ($warehouse['status'] !== 'active') {
            throw new DomainException('Import saldo awal tidak dapat dilakukan pada gudang nonaktif.');
        }

        $context = $this->periodContext->get();
        if ($context['mode'] !== 'period' || $context['selected'] === null) {
            throw new DomainException('Pilih satu periode akuntansi sebelum mengimpor saldo awal.');
        }
        $period = $context['selected'];
        if ($period['status'] !== 'open') {
            throw new DomainException('Import saldo awal hanya tersedia pada periode terbuka.');
        }

        $this->periodContext->requireWritablePeriod((string) $period['start_date']);
        $this->ensurePeriodBalances($warehouseId, $period);
        $periodWarehouse = $this->warehouses->db->table('chemical_warehouse_periods')
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', (int) $period['id'])
            ->get()
            ->getRowArray();
        if ($periodWarehouse === null || $periodWarehouse['source_period_id'] !== null) {
            throw new DomainException('Saldo awal periode ini berasal otomatis dari saldo akhir periode sebelumnya dan tidak dapat diimpor.');
        }

        return ['warehouse' => $warehouse, 'period' => $period];
    }

    /**
     * @param list<int>|null $chemicalIds
     * @param list<int>|null $futureHeaderIds
     * @return array<int, true>
     */
    private function openingImportBlockedChemicalIds(
        int $warehouseId,
        int $periodId,
        ?array $chemicalIds = null,
        ?array $futureHeaderIds = null
    ): array {
        if ($chemicalIds === []) {
            return [];
        }

        $db = $this->warehouses->db;
        if ($futureHeaderIds === null) {
            $periods = (new AccountingPeriodModel())->orderBy('start_date', 'ASC')->findAll();
            $selectedIndex = null;
            foreach ($periods as $index => $period) {
                if ((int) $period['id'] === $periodId) {
                    $selectedIndex = $index;
                    break;
                }
            }
            $futurePeriodIds = $selectedIndex === null
                ? []
                : array_map(
                    static fn(array $period): int => (int) $period['id'],
                    array_slice($periods, $selectedIndex + 1)
                );
            $futureHeaderIds = $futurePeriodIds === []
                ? []
                : array_map(
                    'intval',
                    array_column(
                        $db->table('chemical_warehouse_periods')
                            ->select('period_id')
                            ->where('warehouse_id', $warehouseId)
                            ->whereIn('period_id', $futurePeriodIds)
                            ->get()
                            ->getResultArray(),
                        'period_id'
                    )
                );
        }

        $blockedIds = [];
        $currentMovementsQuery = $db->table('chemical_stock_movements')
            ->select('chemical_id')
            ->where('warehouse_id', $warehouseId)
            ->where('period_id', $periodId)
            ->whereNotIn('movement_type', ['opening', 'opening_allocate']);
        if ($chemicalIds !== null) {
            $currentMovementsQuery->whereIn('chemical_id', $chemicalIds);
        }
        foreach ($currentMovementsQuery->get()->getResultArray() as $movement) {
            $blockedIds[(int) $movement['chemical_id']] = true;
        }

        if ($futureHeaderIds === []) {
            return $blockedIds;
        }

        $futureMovementsQuery = $db->table('chemical_stock_movements')
            ->select('chemical_id')
            ->where('warehouse_id', $warehouseId)
            ->whereIn('period_id', $futureHeaderIds)
            ->whereNotIn('movement_type', ['opening', 'opening_allocate']);
        $futureAllocationsQuery = $db->table('chemical_warehouse_period_stocks')
            ->select('chemical_id')
            ->where('warehouse_id', $warehouseId)
            ->whereIn('period_id', $futureHeaderIds)
            ->where('allocated_quantity >', 0);
        if ($chemicalIds !== null) {
            $futureMovementsQuery->whereIn('chemical_id', $chemicalIds);
            $futureAllocationsQuery->whereIn('chemical_id', $chemicalIds);
        }
        foreach ($futureMovementsQuery->get()->getResultArray() as $movement) {
            $blockedIds[(int) $movement['chemical_id']] = true;
        }
        foreach ($futureAllocationsQuery->get()->getResultArray() as $allocation) {
            $blockedIds[(int) $allocation['chemical_id']] = true;
        }

        return $blockedIds;
    }

    private function openingImportSessionKey(int $warehouseId): string
    {
        return 'warehouse_chemical_opening_import_' . $warehouseId;
    }

    private function openingImportDirectory(int $warehouseId): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'chemical-opening-imports'
            . DIRECTORY_SEPARATOR . $warehouseId;
    }

    private function openingImportState(int $warehouseId): array
    {
        $state = session()->get($this->openingImportSessionKey($warehouseId));
        if (! is_array($state)) {
            return [];
        }
        if (
            ! isset($state['token'], $state['extension'], $state['sheets'])
            || ! is_string($state['token']) || preg_match('/^[a-f0-9]{48}$/', $state['token']) !== 1
            || ! is_string($state['extension']) || ! in_array($state['extension'], ['xls', 'xlsx', 'csv'], true)
            || ! is_array($state['sheets'])
        ) {
            $this->discardOpeningImportFiles($warehouseId);
            return [];
        }
        if (isset($state['preview_token']) && (! is_string($state['preview_token']) || preg_match('/^[a-f0-9]{48}$/', $state['preview_token']) !== 1)) {
            $this->discardOpeningImportFiles($warehouseId);
            return [];
        }
        if (isset($state['job_token']) && (! is_string($state['job_token']) || preg_match('/^[a-f0-9]{48}$/', $state['job_token']) !== 1)) {
            $this->discardOpeningImportFiles($warehouseId);
            return [];
        }

        return $state;
    }

    private function openingImportWorkbookPath(int $warehouseId, array $state): string
    {
        if (
            ! isset($state['token'], $state['extension'])
            || ! is_string($state['token']) || preg_match('/^[a-f0-9]{48}$/', $state['token']) !== 1
            || ! is_string($state['extension']) || ! in_array($state['extension'], ['xls', 'xlsx', 'csv'], true)
        ) {
            return '';
        }

        return $this->openingImportDirectory($warehouseId) . DIRECTORY_SEPARATOR
            . $state['token'] . '.' . $state['extension'];
    }

    private function openingImportPreviewPath(int $warehouseId, string $token): string
    {
        return $this->openingImportDirectory($warehouseId) . DIRECTORY_SEPARATOR . $token . '.json';
    }

    private function openingImportJobPath(int $warehouseId, string $token): string
    {
        return $this->openingImportDirectory($warehouseId) . DIRECTORY_SEPARATOR . $token . '.job.json';
    }

    private function openingImportUrl(int $warehouseId): string
    {
        return site_url('warehouse/chemical-warehouses/' . $warehouseId . '/opening-balances/import');
    }

    private function openingImportStockUrl(int $warehouseId): string
    {
        return site_url('warehouse/chemical-warehouses/' . $warehouseId . '/stock');
    }

    private function jsonResponse(array $data, int $statusCode = 200)
    {
        $data['csrfTokenName'] = csrf_token();
        $data['csrfHash'] = csrf_hash();

        return $this->response->setStatusCode($statusCode)->setJSON($data);
    }

    /**
     * @return array{
     *     byPartNo: array<string, int>,
     *     byName: array<string, int|null>,
     *     namesById: array<int, string>,
     *     partsById: array<int, string>
     * }
     */
    private function loadChemicalLookupMaps(): array
    {
        $byPartNo = [];
        $byName = [];
        $namesById = [];
        $partsById = [];

        foreach ($this->chemicals->select('id, part_no, trade_name')->orderBy('trade_name')->findAll() as $chemical) {
            $chemicalId = (int) $chemical['id'];
            $partNo = (string) $chemical['part_no'];
            $tradeName = (string) $chemical['trade_name'];
            $byPartNo[mb_strtoupper(trim($partNo))] = $chemicalId;
            $namesById[$chemicalId] = $tradeName;
            $partsById[$chemicalId] = $partNo;

            $nameKey = mb_strtoupper(trim($tradeName));
            if ($nameKey !== '') {
                $byName[$nameKey] = array_key_exists($nameKey, $byName) ? null : $chemicalId;
            }
        }

        return [
            'byPartNo'  => $byPartNo,
            'byName'    => $byName,
            'namesById' => $namesById,
            'partsById' => $partsById,
        ];
    }

    /**
     * @param list<list<mixed>> $rows
     * @return array{
     *     row_numbers: list<int>,
     *     mapping: array<string, int>,
     *     overrides: array<int, array<string, string>>,
     *     start_row: int
     * }
     */
    private function parseOpeningImportPayload(array $rows): array
    {
        $mappingInput = $this->request->getPost('mapping');
        $mappingInput = is_array($mappingInput) ? $mappingInput : [];
        $headerRow = filter_var($this->request->getPost('header_row'), FILTER_VALIDATE_INT);
        $startRow = filter_var($this->request->getPost('start_row'), FILTER_VALIDATE_INT);
        $selectedRowsJson = (string) $this->request->getPost('selected_rows');
        $editsJson = (string) $this->request->getPost('edits');
        if (strlen($selectedRowsJson) > 1024 * 1024 || strlen($editsJson) > 8 * 1024 * 1024) {
            throw new \InvalidArgumentException('Pilihan atau perubahan preview melebihi batas ukuran yang diizinkan.');
        }

        $selectedRows = json_decode($selectedRowsJson, true);
        $overrides = json_decode($editsJson === '' ? '{}' : $editsJson, true);
        $columnCount = count($rows[0] ?? []);
        if (
            $headerRow === false || $startRow === false
            || $headerRow < 0 || $headerRow >= $startRow
            || $startRow < 1 || $startRow > count($rows)
            || ! is_array($selectedRows) || ! array_is_list($selectedRows)
            || ! is_array($overrides)
        ) {
            throw new \InvalidArgumentException('Konfigurasi baris atau pilihan preview tidak valid.');
        }

        $mapping = [];
        $usedColumns = [];
        foreach (self::OPENING_IMPORT_FIELDS as $field) {
            $rawValue = $mappingInput[$field] ?? null;
            $column = filter_var($rawValue, FILTER_VALIDATE_INT);
            $isOptionalIdentity = in_array($field, ['part_no', 'chemical_name'], true);
            if ($isOptionalIdentity && ($rawValue === '' || $rawValue === null || $column === -1)) {
                $mapping[$field] = -1;
                continue;
            }
            if ($column === false || $column < 0 || $column >= $columnCount) {
                throw new \InvalidArgumentException('Pilih kolom yang valid untuk identitas kimia, jumlah, dan satuan.');
            }
            if (in_array($column, $usedColumns, true)) {
                throw new \InvalidArgumentException('Pilih kolom berbeda yang valid untuk setiap field.');
            }
            $usedColumns[] = $column;
            $mapping[$field] = $column;
        }
        if ($mapping['part_no'] < 0 && $mapping['chemical_name'] < 0) {
            throw new \InvalidArgumentException('Pilih kolom Part No. atau Nama Kimia sebagai identitas bahan.');
        }

        if ($selectedRows === [] || count($selectedRows) > self::OPENING_IMPORT_MAX_ROWS) {
            throw new \InvalidArgumentException('Pilih satu sampai ' . self::OPENING_IMPORT_MAX_ROWS . ' baris untuk diimpor.');
        }

        $selectedRowNumbers = [];
        foreach ($selectedRows as $rowNumber) {
            if (! is_int($rowNumber) || $rowNumber < $startRow || ! isset($rows[$rowNumber - 1])) {
                throw new \InvalidArgumentException('Pilihan baris import tidak valid.');
            }
            $selectedRowNumbers[$rowNumber] = true;
        }

        $validatedOverrides = [];
        foreach ($overrides as $rowNumber => $rowEdits) {
            $rowNumber = filter_var((string) $rowNumber, FILTER_VALIDATE_INT);
            if ($rowNumber === false || ! isset($selectedRowNumbers[$rowNumber]) || ! is_array($rowEdits) || count($rowEdits) > count(self::OPENING_IMPORT_FIELDS)) {
                throw new \InvalidArgumentException('Perubahan preview tidak sesuai dengan baris yang dipilih.');
            }
            foreach ($rowEdits as $field => $value) {
                if (
                    ! in_array($field, self::OPENING_IMPORT_FIELDS, true)
                    || $mapping[$field] < 0
                    || ! is_string($value)
                ) {
                    throw new \InvalidArgumentException('Field perubahan preview tidak valid.');
                }
                $maxLength = match ($field) {
                    'part_no'       => 50,
                    'chemical_name' => 150,
                    'quantity'      => 19,
                    'unit'          => 20,
                };
                if (mb_strlen(trim($value)) > $maxLength) {
                    throw new \InvalidArgumentException('Nilai perubahan preview terlalu panjang untuk field ' . $field . '.');
                }
                $validatedOverrides[$rowNumber][$field] = trim($value);
            }
        }

        return [
            'row_numbers' => array_map('intval', array_keys($selectedRowNumbers)),
            'mapping'     => $mapping,
            'overrides'   => $validatedOverrides,
            'start_row'   => $startRow,
        ];
    }

    private function isValidOpeningImportJob(mixed $job, int $periodId): bool
    {
        if (
            ! is_array($job)
            || ! isset(
                $job['period_id'],
                $job['row_numbers'],
                $job['mapping'],
                $job['overrides'],
                $job['offset'],
                $job['imported_count'],
                $job['skipped_unknown'],
                $job['skipped_duplicate'],
                $job['skipped_invalid'],
                $job['skipped_conflict']
            )
            || (int) $job['period_id'] !== $periodId
            || ! is_array($job['row_numbers']) || ! array_is_list($job['row_numbers'])
            || ! is_array($job['mapping']) || ! is_array($job['overrides'])
            || ! is_int($job['offset'])
            || ! is_int($job['imported_count'])
            || ! is_int($job['skipped_unknown'])
            || ! is_int($job['skipped_duplicate'])
            || ! is_int($job['skipped_invalid'])
            || ! is_int($job['skipped_conflict'])
            || $job['offset'] < 0 || $job['offset'] > count($job['row_numbers'])
        ) {
            return false;
        }

        foreach (self::OPENING_IMPORT_FIELDS as $field) {
            $minColumn = in_array($field, ['part_no', 'chemical_name'], true) ? -1 : 0;
            if (! isset($job['mapping'][$field]) || ! is_int($job['mapping'][$field]) || $job['mapping'][$field] < $minColumn) {
                return false;
            }
        }
        if ($job['mapping']['part_no'] < 0 && $job['mapping']['chemical_name'] < 0) {
            return false;
        }
        foreach ($job['row_numbers'] as $rowNumber) {
            if (! is_int($rowNumber) || $rowNumber < 1 || $rowNumber > self::OPENING_IMPORT_MAX_ROWS + 1) {
                return false;
            }
        }
        foreach ($job['overrides'] as $rowNumber => $rowEdits) {
            if (! is_numeric($rowNumber) || ! in_array((int) $rowNumber, $job['row_numbers'], true) || ! is_array($rowEdits)) {
                return false;
            }
            foreach ($rowEdits as $field => $value) {
                if (! in_array($field, self::OPENING_IMPORT_FIELDS, true) || $job['mapping'][$field] < 0 || ! is_string($value)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param list<list<mixed>> $rows
     * @param list<int> $rowNumbers
     * @param array<string, int> $mapping
     * @param array<int|string, array<string, string>> $overrides
     * @param array{byPartNo: array<string, int>, byName: array<string, int|null>} $chemicalMaps
     * @return array{
     *     records: list<array{row_number: int, chemical_id: int, quantity: string, unit: string}>,
     *     skipped_unknown: int,
     *     skipped_duplicate: int,
     *     skipped_invalid: int
     * }
     */
    private function prepareOpeningImportRecords(
        array $rows,
        array $rowNumbers,
        array $mapping,
        array $overrides,
        array $chemicalMaps
    ): array {
        $records = [];
        $seenChemicalIds = [];
        $skippedUnknown = 0;
        $skippedDuplicate = 0;
        $skippedInvalid = 0;

        foreach ($rowNumbers as $rowNumber) {
            $row = $rows[$rowNumber - 1];
            $partNo = $mapping['part_no'] < 0
                ? ''
                : mb_strtoupper(trim((string) ($row[$mapping['part_no']] ?? '')));
            $chemicalName = $mapping['chemical_name'] < 0
                ? ''
                : mb_strtoupper(trim((string) ($row[$mapping['chemical_name']] ?? '')));
            $quantity = trim((string) ($row[$mapping['quantity']] ?? ''));
            $unit = mb_strtoupper(trim((string) ($row[$mapping['unit']] ?? '')));

            foreach ($overrides[$rowNumber] ?? [] as $field => $value) {
                if ($field === 'part_no') {
                    $partNo = mb_strtoupper($value);
                } elseif ($field === 'chemical_name') {
                    $chemicalName = mb_strtoupper($value);
                } elseif ($field === 'quantity') {
                    $quantity = $value;
                } else {
                    $unit = mb_strtoupper($value);
                }
            }

            if (
                ($partNo === '' && $chemicalName === '')
                || preg_match('/^\d{1,15}(?:[.,]\d{1,3})?$/', $quantity) !== 1
                || mb_strlen($unit) < 1
                || mb_strlen($unit) > 20
            ) {
                $skippedInvalid++;
                continue;
            }

            $partNoChemicalId = $partNo === '' ? null : ($chemicalMaps['byPartNo'][$partNo] ?? null);
            $nameChemicalId = $chemicalName === '' ? null : ($chemicalMaps['byName'][$chemicalName] ?? null);
            if (
                ($partNo !== '' && $partNoChemicalId === null)
                || ($chemicalName !== '' && $nameChemicalId === null)
                || ($partNoChemicalId !== null && $nameChemicalId !== null && $partNoChemicalId !== $nameChemicalId)
            ) {
                $skippedUnknown++;
                continue;
            }

            $chemicalId = $partNoChemicalId ?? $nameChemicalId;
            if (isset($seenChemicalIds[$chemicalId])) {
                $skippedDuplicate++;
                continue;
            }

            $seenChemicalIds[$chemicalId] = true;
            $records[] = [
                'row_number'  => $rowNumber,
                'chemical_id' => $chemicalId,
                'quantity'    => str_replace(',', '.', $quantity),
                'unit'        => $unit,
            ];
        }

        return [
            'records'           => $records,
            'skipped_unknown'   => $skippedUnknown,
            'skipped_duplicate' => $skippedDuplicate,
            'skipped_invalid'   => $skippedInvalid,
        ];
    }

    /**
     * @param list<array{row_number: int, chemical_id: int, quantity: string, unit: string}> $records
     * @return array{imported_count: int, skipped_duplicate: int, skipped_conflict: int}
     */
    private function filterAndPersistOpeningImportRecords(int $warehouseId, array $period, array $records): array
    {
        if ($records === []) {
            return ['imported_count' => 0, 'skipped_duplicate' => 0, 'skipped_conflict' => 0];
        }

        $db = $this->warehouses->db;
        $periodId = (int) $period['id'];
        $existingStockIds = array_fill_keys(array_map(
            'intval',
            array_column(
                $db->table('chemical_warehouse_period_stocks')
                    ->select('chemical_id')
                    ->where('warehouse_id', $warehouseId)
                    ->where('period_id', $periodId)
                    ->get()
                    ->getResultArray(),
                'chemical_id'
            )
        ), true);

        $skippedDuplicate = 0;
        $records = array_values(array_filter($records, static function (array $record) use (&$existingStockIds, &$skippedDuplicate): bool {
            $chemicalId = $record['chemical_id'];
            if (isset($existingStockIds[$chemicalId])) {
                $skippedDuplicate++;
                return false;
            }
            $existingStockIds[$chemicalId] = true;
            return true;
        }));

        if ($records === []) {
            return ['imported_count' => 0, 'skipped_duplicate' => $skippedDuplicate, 'skipped_conflict' => 0];
        }

        $periods = (new AccountingPeriodModel())->orderBy('start_date', 'ASC')->findAll();
        $selectedIndex = null;
        foreach ($periods as $index => $candidatePeriod) {
            if ((int) $candidatePeriod['id'] === $periodId) {
                $selectedIndex = $index;
                break;
            }
        }
        $futurePeriods = $selectedIndex === null ? [] : array_slice($periods, $selectedIndex + 1);
        $futurePeriodIds = array_map(static fn (array $futurePeriod): int => (int) $futurePeriod['id'], $futurePeriods);
        $futureHeaders = $futurePeriodIds === [] ? [] : $db->table('chemical_warehouse_periods')
            ->where('warehouse_id', $warehouseId)
            ->whereIn('period_id', $futurePeriodIds)
            ->get()
            ->getResultArray();
        $periodsById = [];
        foreach ($periods as $candidatePeriod) {
            $periodsById[(int) $candidatePeriod['id']] = $candidatePeriod;
        }

        $candidateIds = array_column($records, 'chemical_id');
        $futureHeaderIds = array_map(static fn (array $header): int => (int) $header['period_id'], $futureHeaders);
        $blockedIds = $this->openingImportBlockedChemicalIds(
            $warehouseId,
            $periodId,
            $candidateIds,
            $futureHeaderIds
        );

        $beforeBlockedCount = count($records);
        $records = array_values(array_filter($records, static fn (array $record): bool => ! isset($blockedIds[$record['chemical_id']])));
        $skippedConflict = $beforeBlockedCount - count($records);

        if ($records === []) {
            return ['imported_count' => 0, 'skipped_duplicate' => $skippedDuplicate, 'skipped_conflict' => $skippedConflict];
        }

        $transactionStarted = false;
        try {
            $db->transBegin();
            $transactionStarted = true;
            $now = date('Y-m-d H:i:s');
            foreach ($records as $record) {
                $chemicalId = (int) $record['chemical_id'];
                $quantityMilli = $this->quantityInMilli((string) $record['quantity']);
                $quantity = $this->quantityFromMilli($quantityMilli);
                $unit = (string) $record['unit'];
                $db->table('chemical_warehouse_period_stocks')->insert([
                    'warehouse_id'               => $warehouseId,
                    'period_id'                  => $periodId,
                    'chemical_id'                => $chemicalId,
                    'opening_quantity'           => $quantity,
                    'opening_available_quantity' => $quantity,
                    'opening_allocated_quantity' => '0.000',
                    'quantity'                   => $quantity,
                    'allocated_quantity'         => '0.000',
                    'unit'                       => $unit,
                    'created_at'                 => $now,
                    'updated_at'                 => $now,
                ]);
                $this->upsertOpeningMovement(
                    $warehouseId,
                    $period,
                    $chemicalId,
                    $quantity,
                    $unit,
                    'Saldo awal periode ' . $period['name'] . ' (Available ' . $quantity . ' + Allocated 0.000)'
                );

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
                        'opening_quantity'           => $quantity,
                        'opening_available_quantity' => $quantity,
                        'opening_allocated_quantity' => '0.000',
                        'quantity'                   => $quantity,
                        'allocated_quantity'         => '0.000',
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
                    $sourcePeriod = $periodsById[(int) $futureHeader['source_period_id']] ?? $period;
                    $this->upsertOpeningMovement(
                        $warehouseId,
                        $futurePeriod,
                        $chemicalId,
                        $quantity,
                        $unit,
                        'Saldo awal dibawa dari periode ' . $sourcePeriod['name']
                            . ' (Available ' . $quantity . ' + Allocated 0.000)'
                    );
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak import saldo awal.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $db->transRollback();
            }
            throw $exception;
        }

        return [
            'imported_count'    => count($records),
            'skipped_duplicate' => $skippedDuplicate,
            'skipped_conflict'  => $skippedConflict,
        ];
    }

    private function discardOpeningImportJobState(int $warehouseId, array &$state): void
    {
        $jobToken = $state['job_token'] ?? null;
        if (is_string($jobToken) && preg_match('/^[a-f0-9]{48}$/', $jobToken) === 1) {
            $jobPath = $this->openingImportJobPath($warehouseId, $jobToken);
            if (is_file($jobPath) && ! unlink($jobPath)) {
                log_message('warning', 'Unable to remove staged chemical opening import job state.');
            }
        }
        unset($state['job_token']);
    }

    private function loadOpeningImportRows(int $warehouseId, array $state): array
    {
        $token = $state['preview_token'] ?? null;
        if (! is_string($token) || preg_match('/^[a-f0-9]{48}$/', $token) !== 1) {
            return [];
        }

        $path = $this->openingImportPreviewPath($warehouseId, $token);
        if (! is_file($path)) {
            return [];
        }
        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException('Gagal membaca data preview import saldo awal.');
        }
        $rows = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new \UnexpectedValueException('Data preview import saldo awal tidak valid.');
        }
        foreach ($rows as $row) {
            if (! is_array($row) || ! array_is_list($row)) {
                throw new \UnexpectedValueException('Data preview import berisi baris yang tidak valid.');
            }
        }

        return $rows;
    }

    private function discardOpeningImportFiles(int $warehouseId): void
    {
        $key = $this->openingImportSessionKey($warehouseId);
        $state = session()->get($key);
        if (is_array($state)) {
            $workbookPath = $this->openingImportWorkbookPath($warehouseId, $state);
            if ($workbookPath !== '' && is_file($workbookPath) && ! unlink($workbookPath)) {
                log_message('warning', 'Unable to remove staged chemical opening import workbook.');
            }
            $previewToken = $state['preview_token'] ?? null;
            if (is_string($previewToken) && preg_match('/^[a-f0-9]{48}$/', $previewToken) === 1) {
                $previewPath = $this->openingImportPreviewPath($warehouseId, $previewToken);
                if (is_file($previewPath) && ! unlink($previewPath)) {
                    log_message('warning', 'Unable to remove staged chemical opening import preview.');
                }
            }
            $this->discardOpeningImportJobState($warehouseId, $state);
        }
        session()->remove($key);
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
    /**
     * Porsi kimia dari stok formulasi (KG) pada gudang dan periode. Dihitung dari stok akhir tiap versi
     * formulasi × dosis persen resepnya. Dipakai untuk menambah stok on hand kimia.
     */
    /** Ekuivalen kimia yang keluar saat stok formulasi di-issue, dihitung hanya untuk komposisi persen yang terdefinisi. */
    private function formulationIssueShareKgSql(int $warehouseId, int $periodId, string $chemicalExpr = ''): string
    {
        $chemicalSql = $chemicalExpr !== '' ? ' AND i.chemical_id = ' . $chemicalExpr : '';

        return '(SELECT COALESCE(SUM(m.quantity * i.dosage / 100), 0)
            FROM finishing_formulation_stock_movements m
            JOIN finishing_formulation_items i ON i.detail_version_id = m.formulation_detail_id
            JOIN chemicals tc ON tc.id = i.chemical_id AND tc.is_tracked = 1
            WHERE m.warehouse_id = ' . $warehouseId . ' AND m.period_id = ' . $periodId
            . " AND m.movement_type IN ('issue', 'adjust_out')"
            . " AND LOWER(TRIM(i.dosage_unit)) IN ('%', 'persen', 'percent')" . $chemicalSql . ')';
    }

    /** Ekuivalen issue formulasi dalam satuan stok kimia per chemical. */
    private function formulationIssueShareUnitSql(int $warehouseId, int $periodId): string
    {
        return '(' . $this->formulationIssueShareKgSql($warehouseId, $periodId, 'chemical_warehouse_period_stocks.chemical_id') . ')'
            . ' / COALESCE((SELECT cv.kg_factor FROM chemical_unit_conversions cv'
            . ' WHERE cv.unit = chemical_warehouse_period_stocks.unit LIMIT 1), 1)';
    }

    private function formulationShareKgSql(int $warehouseId, int $periodId, string $chemicalExpr = '', string $balanceColumn = 'fb.quantity'): string
    {
        $chemicalSql = $chemicalExpr !== '' ? ' AND i.chemical_id = ' . $chemicalExpr : '';

        return '(SELECT COALESCE(SUM(' . $balanceColumn . ' * i.dosage / 100), 0)
            FROM finishing_formulation_stock_period_balances fb
            JOIN finishing_formulation_items i ON i.detail_version_id = fb.formulation_detail_id
            JOIN chemicals tc ON tc.id = i.chemical_id AND tc.is_tracked = 1
            WHERE fb.warehouse_id = ' . $warehouseId . ' AND fb.period_id = ' . $periodId
            . " AND LOWER(TRIM(i.dosage_unit)) IN ('%', 'persen', 'percent')" . $chemicalSql . ')';
    }

    /** Porsi formulasi per chemical, dikonversi dari KG ke satuan stok kimia tersebut. */
    private function formulationShareUnitSql(int $warehouseId, int $periodId, string $balanceColumn = 'fb.quantity'): string
    {
        return '(' . $this->formulationShareKgSql($warehouseId, $periodId, 'chemical_warehouse_period_stocks.chemical_id', $balanceColumn) . ')'
            . ' / COALESCE((SELECT cv.kg_factor FROM chemical_unit_conversions cv'
            . ' WHERE cv.unit = chemical_warehouse_period_stocks.unit LIMIT 1), 1)';
    }

}
