<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use Modules\Warehouse\Models\ChemicalModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Throwable;

class Chemicals extends BaseController
{
    private const IMPORT_SESSION_KEY = 'warehouse_chemical_import';
    private const IMPORT_UPLOAD_SESSION_KEY = 'warehouse_chemical_import_upload';
    private const IMPORT_SHEET_SESSION_KEY = 'warehouse_chemical_import_sheet';
    private const IMPORT_SELECTED_SHEET_SESSION_KEY = 'warehouse_chemical_import_selected_sheet';
    private const IMPORT_JOB_SESSION_KEY = 'warehouse_chemical_import_job';
    private const IMPORT_MAX_BYTES = 5242880;
    private const IMPORT_MAX_ROWS = 5000;
    private const IMPORT_MAX_COLUMNS = 40;
    private const IMPORT_BATCH_SIZE = 100;
    private const IMPORT_FIELDS = ['part_no', 'trade_name', 'usage_tags', 'supplier'];

    private ChemicalModel $chemicals;

    public function __construct()
    {
        $this->chemicals = new ChemicalModel();
    }

    public function index()
    {
        $conversions = $this->chemicals->db->table('chemical_unit_conversions')
            ->select('id, unit, kg_factor')
            ->orderBy('unit', 'ASC')
            ->get()
            ->getResultArray();

        return $this->render('Modules\Warehouse\Views\chemicals', [
            'title'       => 'Master Kimia',
            'suppliers'   => $this->chemicals->distinctSuppliers(),
            'usageTags'   => $this->chemicals->distinctUsageTags(),
            'conversions' => $conversions,
        ]);
    }

    public function conversions()
    {
        return redirect()->to('/warehouse/chemicals?open=conversions');
    }

    public function conversionsData()
    {
        $conversions = $this->chemicals->db->table('chemical_unit_conversions')
            ->select('id, unit, kg_factor')
            ->orderBy('unit', 'ASC')
            ->get()
            ->getResultArray();

        return $this->jsonResponse(['conversions' => $conversions]);
    }

    public function storeConversion()
    {
        $conversion = $this->validatedConversion();
        if ($conversion === null) {
            return redirect()->to('/warehouse/chemicals?open=conversions')->withInput()->with('error', 'Isi satuan dan faktor konversi yang valid.');
        }

        $db = $this->chemicals->db;
        $existing = $db->table('chemical_unit_conversions')
            ->where('unit', $conversion['unit'])
            ->get()
            ->getRowArray();
        $conversion['updated_at'] = date('Y-m-d H:i:s');
        if ($existing === null) {
            $conversion['created_at'] = $conversion['updated_at'];
            $saved = $db->table('chemical_unit_conversions')->insert($conversion);
        } else {
            $saved = $db->table('chemical_unit_conversions')
                ->where('id', (int) $existing['id'])
                ->update(['kg_factor' => $conversion['kg_factor'], 'updated_at' => $conversion['updated_at']]);
        }
        if (! $saved) {
            return redirect()->to('/warehouse/chemicals?open=conversions')->withInput()->with('error', 'Faktor konversi gagal disimpan.');
        }

        return redirect()->to('/warehouse/chemicals?open=conversions')->with('success', 'Faktor konversi berhasil disimpan.');
    }

    public function updateConversion(int $id)
    {
        $db = $this->chemicals->db;
        if ($db->table('chemical_unit_conversions')->where('id', $id)->countAllResults() === 0) {
            return redirect()->to('/warehouse/chemicals?open=conversions')->with('error', 'Konfigurasi konversi tidak ditemukan.');
        }
        $conversion = $this->validatedConversion();
        if ($conversion === null) {
            return redirect()->to('/warehouse/chemicals?open=conversions')->withInput()->with('error', 'Isi satuan dan faktor konversi yang valid.');
        }
        $duplicate = $db->table('chemical_unit_conversions')
            ->where('unit', $conversion['unit'])
            ->where('id !=', $id)
            ->countAllResults() > 0;
        if ($duplicate) {
            return redirect()->to('/warehouse/chemicals?open=conversions')->with('error', 'Konversi untuk satuan tersebut sudah ada.');
        }

        $conversion['updated_at'] = date('Y-m-d H:i:s');
        if (! $db->table('chemical_unit_conversions')->where('id', $id)->update($conversion)) {
            return redirect()->to('/warehouse/chemicals?open=conversions')->with('error', 'Faktor konversi gagal diperbarui.');
        }

        return redirect()->to('/warehouse/chemicals?open=conversions')->with('success', 'Faktor konversi berhasil diperbarui.');
    }

    public function deleteConversion(int $id)
    {
        $db = $this->chemicals->db;
        $conversion = $db->table('chemical_unit_conversions')->where('id', $id)->get()->getRowArray();
        if ($conversion === null) {
            return redirect()->to('/warehouse/chemicals?open=conversions')->with('error', 'Konfigurasi konversi tidak ditemukan.');
        }
        if (! $db->table('chemical_unit_conversions')->where('id', $id)->delete()) {
            return redirect()->to('/warehouse/chemicals?open=conversions')->with('error', 'Faktor konversi gagal dihapus.');
        }

        return redirect()->to('/warehouse/chemicals?open=conversions')->with('success', 'Faktor konversi dihapus; satuan ini kembali memakai faktor default 1.');
    }

    public function datatable()
    {
        $draw = max(0, (int) $this->request->getPost('draw'));
        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $search = trim((string) ($this->request->getPost('search')['value'] ?? ''));
        $order = $this->request->getPost('order');
        $orderColumn = (int) ($order[0]['column'] ?? 2);
        $orderDirection = strtolower((string) ($order[0]['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $orderColumns = [
            1 => 'part_no',
            2 => 'trade_name',
            3 => 'usage_tags',
            4 => 'supplier',
        ];
        $orderBy = $orderColumns[$orderColumn] ?? 'trade_name';
        $db = $this->chemicals->db;

        $totalRecords = $db->table('chemicals')->countAllResults();
        $builder = $db->table('chemicals');
        if ($search !== '') {
            $builder->groupStart()
                ->like('part_no', $search)
                ->orLike('trade_name', $search)
                ->orLike('usage_tags', $search)
                ->orLike('supplier', $search)
                ->groupEnd();
        }
        $filteredRecords = $builder->countAllResults(false);
        $builder
            ->select('id, part_no, trade_name, usage_tags, supplier, is_tracked')
            ->orderBy($orderBy, $orderDirection);
        if ($length !== -1) {
            $builder->limit($length, $start);
        }
        $chemicals = $builder->get()
            ->getResultArray();

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $chemicals,
        ]);
    }

    public function import()
    {
        try {
            $rows = $this->loadStagedRows();
            $sheets = $this->loadUploadedSheets();
        } catch (Throwable $exception) {
            log_message('error', 'Chemical import preview could not be loaded: {message}', ['message' => $exception->getMessage()]);
            $this->discardStagedFile();

            return redirect()->to('/warehouse/chemicals/import')->with('error', 'Data preview import rusak atau tidak dapat dibaca. Silakan unggah file kembali.');
        }

        $existingPartNos = array_map(
            static fn(array $row): string => mb_strtoupper(trim((string) $row['part_no'])),
            $this->chemicals->select('part_no')->findAll()
        );

        return $this->render('Modules\Warehouse\Views\chemical_import', [
            'title'            => 'Import Master Kimia',
            'importRows'          => $rows,
            'existingPartNos'     => array_values(array_unique($existingPartNos)),
            'importSheets'        => $sheets,
            'selectedSheet'       => session()->get(self::IMPORT_SELECTED_SHEET_SESSION_KEY),
            'hasUploadedWorkbook' => is_file($this->uploadedWorkbookPath()),
            'maxRows'             => self::IMPORT_MAX_ROWS,
            'importFields'        => self::IMPORT_FIELDS,
        ]);
    }

    public function uploadImport()
    {
        $file = $this->request->getFile('import_file');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->jsonResponse(['message' => 'Pilih file XLS, XLSX, atau CSV yang valid.'], 422);
        }

        $extension = strtolower($file->getClientExtension());
        if (! in_array($extension, ['xls', 'xlsx', 'csv'], true)) {
            return $this->jsonResponse(['message' => 'Format file tidak didukung. Gunakan XLS, XLSX, atau CSV.'], 422);
        }
        if ($file->getSize() > self::IMPORT_MAX_BYTES) {
            return $this->jsonResponse(['message' => 'Ukuran file maksimal 5 MB.'], 422);
        }

        $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'chemical-imports';
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            return $this->jsonResponse(['message' => 'Penyimpanan sementara import tidak dapat dibuat.'], 500);
        }

        $this->discardStagedFile();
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
                log_message('warning', 'Unable to remove invalid uploaded chemical import workbook.');
            }
            log_message('warning', 'Chemical import file could not be parsed: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'File tidak dapat dibaca. Pastikan file XLS, XLSX, atau CSV tidak rusak.'], 422);
        }

        session()->set(self::IMPORT_UPLOAD_SESSION_KEY, [
            'token'     => $token,
            'extension' => $extension,
        ]);
        session()->set(self::IMPORT_SHEET_SESSION_KEY, $sheetNames);

        return $this->jsonResponse([
            'message' => 'File diterima. Pilih sheet yang akan divalidasi.',
            'sheets'  => array_map(static fn(int $index, string $name): array => [
                'index' => $index,
                'name'  => $name,
            ], array_keys($sheetNames), $sheetNames),
        ]);
    }

    public function validateImportSheet()
    {
        $sheetIndex = filter_var($this->request->getPost('sheet_index'), FILTER_VALIDATE_INT);
        $sheetNames = session()->get(self::IMPORT_SHEET_SESSION_KEY);
        $path = $this->uploadedWorkbookPath();
        if (
            ! is_file($path) || ! is_array($sheetNames) || $sheetIndex === false
            || $sheetIndex < 0 || ! isset($sheetNames[$sheetIndex])
        ) {
            return $this->jsonResponse(['message' => 'Unggah file dan pilih sheet yang valid terlebih dahulu.'], 422);
        }

        try {
            $readerType = IOFactory::identify($path);
            $reader = IOFactory::createReader($readerType);
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly([$sheetNames[$sheetIndex]]);
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheetByName($sheetNames[$sheetIndex]);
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
            if ($highestRow > self::IMPORT_MAX_ROWS + 1 || $columnCount > self::IMPORT_MAX_COLUMNS) {
                $spreadsheet->disconnectWorksheets();
                return $this->jsonResponse([
                    'message' => 'Sheet melebihi batas ' . self::IMPORT_MAX_ROWS . ' baris data atau ' . self::IMPORT_MAX_COLUMNS . ' kolom.',
                ], 422);
            }

            $rows = $sheet->rangeToArray('A1:' . $highestColumn . $highestRow, '', true, true, false);
            $spreadsheet->disconnectWorksheets();
        } catch (Throwable $exception) {
            log_message('warning', 'Chemical import sheet could not be validated: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'Sheet tidak dapat dibaca. Periksa file lalu coba kembali.'], 422);
        }

        $token = bin2hex(random_bytes(24));
        $previewPath = $this->previewPath($token);
        $json = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || file_put_contents($previewPath, $json, LOCK_EX) === false) {
            return $this->jsonResponse(['message' => 'Data preview gagal disimpan.'], 500);
        }

        session()->set(self::IMPORT_SESSION_KEY, $token);
        session()->set(self::IMPORT_SELECTED_SHEET_SESSION_KEY, [
            'index' => $sheetIndex,
            'name'  => $sheetNames[$sheetIndex],
        ]);

        return $this->jsonResponse([
            'message'  => 'Sheet berhasil divalidasi. Atur pemetaan kolom dan baris data.',
            'redirect' => site_url('warehouse/chemicals/import'),
        ]);
    }

    public function startImport()
    {
        try {
            $rows = $this->loadStagedRows();
        } catch (Throwable $exception) {
            log_message('error', 'Chemical import could not be prepared: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'Data preview rusak atau tidak dapat dibaca. Unggah file kembali.'], 422);
        }

        if ($rows === []) {
            return $this->jsonResponse(['message' => 'Preview import tidak tersedia. Unggah dan validasi sheet kembali.'], 422);
        }

        $headerRow = filter_var($this->request->getPost('header_row'), FILTER_VALIDATE_INT);
        $startRow = filter_var($this->request->getPost('start_row'), FILTER_VALIDATE_INT);
        $mapping = $this->request->getPost('mapping');
        $selectedRows = json_decode((string) $this->request->getPost('selected_rows'), true);
        $rawOverrides = (string) $this->request->getPost('edits');
        if (strlen($rawOverrides) > 8 * 1024 * 1024) {
            return $this->jsonResponse(['message' => 'Perubahan preview melebihi batas ukuran yang diizinkan.'], 422);
        }
        $overrides = json_decode($rawOverrides === '' ? '{}' : $rawOverrides, true);
        if (
            $headerRow === false || $startRow === false || $startRow < 1
            || $startRow > count($rows)
            || ($headerRow !== 0 && ($headerRow < 1 || $headerRow >= $startRow))
            || ! is_array($mapping) || ! is_array($selectedRows) || ! is_array($overrides)
        ) {
            return $this->jsonResponse(['message' => 'Konfigurasi import tidak valid.'], 422);
        }

        $columnCount = count($rows[0] ?? []);
        $fieldColumns = [];
        foreach (self::IMPORT_FIELDS as $field) {
            $column = filter_var($mapping[$field] ?? null, FILTER_VALIDATE_INT);
            if ($field === 'supplier' && ($column === false || $column === null || $column === -1)) {
                $mapping[$field] = -1;
                continue;
            }
            if ($column === false || $column < 0 || $column >= $columnCount) {
                return $this->jsonResponse(['message' => 'Pilih kolom sumber untuk semua field wajib.'], 422);
            }
            if ($column >= 0 && in_array($column, $fieldColumns, true)) {
                return $this->jsonResponse(['message' => 'Setiap field wajib harus dipetakan ke kolom yang berbeda.'], 422);
            }
            if ($column >= 0) {
                $fieldColumns[] = $column;
            }
            $mapping[$field] = $column;
        }

        if ($selectedRows === [] || count($selectedRows) > self::IMPORT_MAX_ROWS) {
            return $this->jsonResponse(['message' => 'Pilih satu sampai ' . self::IMPORT_MAX_ROWS . ' baris untuk diimpor.'], 422);
        }

        $rowNumbers = [];
        foreach ($selectedRows as $rowNumber) {
            if (! is_int($rowNumber) || $rowNumber < $startRow || ! isset($rows[$rowNumber - 1])) {
                return $this->jsonResponse(['message' => 'Pilihan baris import tidak valid.'], 422);
            }
            $rowNumbers[$rowNumber] = true;
        }

        $validatedOverrides = [];
        foreach ($overrides as $rowNumber => $rowEdits) {
            $rowNumber = filter_var((string) $rowNumber, FILTER_VALIDATE_INT);
            if ($rowNumber === false || ! isset($rowNumbers[$rowNumber]) || ! is_array($rowEdits)) {
                return $this->jsonResponse(['message' => 'Perubahan preview tidak sesuai dengan baris yang dipilih.'], 422);
            }
            if (count($rowEdits) > count(self::IMPORT_FIELDS)) {
                return $this->jsonResponse(['message' => 'Jumlah perubahan pada baris preview tidak valid.'], 422);
            }

            foreach ($rowEdits as $field => $value) {
                if (
                    ! in_array($field, self::IMPORT_FIELDS, true)
                    || $mapping[$field] < 0
                    || ! is_string($value)
                ) {
                    return $this->jsonResponse(['message' => 'Field perubahan preview tidak valid.'], 422);
                }

                $maxLength = match ($field) {
                    'part_no' => 50,
                    'trade_name', 'supplier' => 150,
                    'usage_tags' => 1000,
                };
                if (mb_strlen(trim($value)) > $maxLength) {
                    return $this->jsonResponse(['message' => 'Nilai perubahan preview terlalu panjang untuk field ' . $field . '.'], 422);
                }
                $validatedOverrides[$rowNumber][$field] = trim($value);
            }
        }

        $job = [
            'row_numbers'      => array_map('intval', array_keys($rowNumbers)),
            'mapping'          => $mapping,
            'overrides'        => $validatedOverrides,
            'start_row'        => $startRow,
            'offset'            => 0,
            'imported_count'    => 0,
            'skipped_duplicate' => 0,
            'skipped_invalid'   => 0,
        ];
        $this->discardImportJobState();
        $token = bin2hex(random_bytes(24));
        try {
            $jobJson = json_encode($job, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            log_message('error', 'Chemical import job could not be encoded: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'Status import tidak dapat disiapkan.'], 500);
        }
        if (file_put_contents($this->jobPath($token), $jobJson, LOCK_EX) === false) {
            return $this->jsonResponse(['message' => 'Status import sementara gagal disimpan.'], 500);
        }
        session()->set(self::IMPORT_JOB_SESSION_KEY, $token);

        return $this->jsonResponse([
            'message' => 'Validasi server selesai. Import dimulai.',
            'total'   => count($job['row_numbers']),
        ]);
    }

    public function processImportBatch()
    {
        $token = session()->get(self::IMPORT_JOB_SESSION_KEY);
        if (! is_string($token) || preg_match('/^[a-f0-9]{48}$/', $token) !== 1) {
            return $this->jsonResponse(['message' => 'Sesi import tidak tersedia. Mulai proses import kembali.'], 409);
        }

        $jobPath = $this->jobPath($token);
        if (! is_file($jobPath)) {
            return $this->jsonResponse(['message' => 'Status import tidak ditemukan. Mulai proses import kembali.'], 409);
        }
        try {
            $job = json_decode((string) file_get_contents($jobPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            log_message('error', 'Chemical import job could not be read: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse(['message' => 'Status import rusak atau tidak dapat dibaca.'], 500);
        }

        if (
            ! is_array($job) || ! isset($job['row_numbers'], $job['mapping'], $job['offset'])
            || ! is_array($job['row_numbers']) || ! array_is_list($job['row_numbers'])
            || ! is_array($job['mapping']) || ! isset($job['overrides']) || ! is_array($job['overrides'])
            || ! is_int($job['offset'])
            || ! isset($job['imported_count'], $job['skipped_duplicate'], $job['skipped_invalid'])
            || ! is_int($job['imported_count']) || ! is_int($job['skipped_duplicate']) || ! is_int($job['skipped_invalid'])
            || $job['offset'] < 0 || $job['offset'] > count($job['row_numbers'])
        ) {
            return $this->jsonResponse(['message' => 'Status import tidak valid.'], 500);
        }
        foreach (self::IMPORT_FIELDS as $field) {
            if (
                ! isset($job['mapping'][$field]) || ! is_int($job['mapping'][$field])
                || ($field !== 'supplier' && $job['mapping'][$field] < 0)
                || ($field === 'supplier' && $job['mapping'][$field] < -1)
            ) {
                return $this->jsonResponse(['message' => 'Pemetaan pada status import tidak valid.'], 500);
            }
        }
        foreach ($job['row_numbers'] as $rowNumber) {
            if (! is_int($rowNumber) || $rowNumber < 1 || $rowNumber > self::IMPORT_MAX_ROWS + 1) {
                return $this->jsonResponse(['message' => 'Daftar baris pada status import tidak valid.'], 500);
            }
        }
        foreach ($job['overrides'] as $rowNumber => $rowEdits) {
            if (! is_numeric($rowNumber) || ! in_array((int) $rowNumber, $job['row_numbers'], true) || ! is_array($rowEdits)) {
                return $this->jsonResponse(['message' => 'Perubahan pada status import tidak valid.'], 500);
            }
            foreach ($rowEdits as $field => $value) {
                if (
                    ! in_array($field, self::IMPORT_FIELDS, true)
                    || $job['mapping'][$field] < 0
                    || ! is_string($value)
                ) {
                    return $this->jsonResponse(['message' => 'Field perubahan pada status import tidak valid.'], 500);
                }
            }
        }

        try {
            $rows = $this->loadStagedRows();
            $batchRows = array_slice($job['row_numbers'], (int) $job['offset'], self::IMPORT_BATCH_SIZE);
            $existing = [];
            foreach ($this->chemicals->select('part_no')->findAll() as $chemical) {
                $existing[mb_strtoupper(trim((string) $chemical['part_no']))] = true;
            }

            $seen = [];
            $validRows = [];
            $skippedDuplicate = 0;
            $skippedInvalid = 0;
            foreach ($batchRows as $rowNumber) {
                $source = $rows[$rowNumber - 1] ?? null;
                if (! is_array($source)) {
                    throw new \UnexpectedValueException('Baris import tidak ditemukan pada preview.');
                }
                $data = $this->normalizeImportRow($source, $job['mapping'], $job['overrides'][$rowNumber] ?? []);
                $partNo = mb_strtoupper($data['part_no']);
                if ($partNo !== '' && (isset($existing[$partNo]) || isset($seen[$partNo]))) {
                    $skippedDuplicate++;
                    continue;
                }
                if (! $this->isValidImportRow($data)) {
                    $skippedInvalid++;
                    continue;
                }

                $seen[$partNo] = true;
                $validRows[] = $data;
            }

            $db = $this->chemicals->db;
            $transactionStarted = false;
            if ($validRows !== []) {
                $db->transBegin();
                $transactionStarted = true;
                foreach ($validRows as $data) {
                    if ($this->chemicals->insert($data) === false) {
                        throw new \RuntimeException('Validasi model menolak salah satu baris import.');
                    }
                }
                if ($db->transStatus() === false) {
                    throw new \RuntimeException('Database menolak batch import.');
                }
                $db->transCommit();
            }
        } catch (Throwable $exception) {
            if (! empty($transactionStarted)) {
                $db->transRollback();
            }
            log_message('error', 'Chemical import batch failed: {message}', ['message' => $exception->getMessage()]);
            return $this->jsonResponse([
                'message'       => 'Batch import gagal. Data yang berhasil disimpan pada batch sebelumnya tetap tersimpan.',
                'importedCount' => (int) ($job['imported_count'] ?? 0),
                'processed'     => (int) ($job['offset'] ?? 0),
                'total'         => count($job['row_numbers']),
            ], 500);
        }

        $job['offset'] += count($batchRows);
        $job['imported_count'] += count($validRows);
        $job['skipped_duplicate'] += $skippedDuplicate;
        $job['skipped_invalid'] += $skippedInvalid;
        $total = count($job['row_numbers']);
        $done = $job['offset'] >= $total;

        if (! $done) {
            try {
                $jobJson = json_encode($job, JSON_THROW_ON_ERROR);
            } catch (Throwable $exception) {
                log_message('error', 'Chemical import progress could not be encoded: {message}', ['message' => $exception->getMessage()]);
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
            'skippedDuplicate' => $job['skipped_duplicate'],
            'skippedInvalid'   => $job['skipped_invalid'],
        ];
        $this->discardStagedFile();
        session()->setFlashdata(
            'success',
            "Import selesai. Berhasil: {$summary['importedCount']}; duplikat dilewati: {$summary['skippedDuplicate']}; baris tidak valid: {$summary['skippedInvalid']}."
        );

        return $this->jsonResponse($summary + ['redirect' => site_url('warehouse/chemicals')]);
    }

    public function commitImport()
    {
        try {
            $rows = $this->loadStagedRows();
        } catch (Throwable $exception) {
            log_message('error', 'Chemical import preview could not be committed: {message}', ['message' => $exception->getMessage()]);
            $this->discardStagedFile();

            return redirect()->to('/warehouse/chemicals/import')->with('error', 'Data preview import rusak atau tidak dapat dibaca. Silakan unggah file kembali.');
        }

        if ($rows === []) {
            return redirect()->to('/warehouse/chemicals/import')->with('error', 'Sesi import tidak tersedia. Unggah file kembali.');
        }

        $headerRow = filter_var($this->request->getPost('header_row'), FILTER_VALIDATE_INT);
        $startRow = filter_var($this->request->getPost('start_row'), FILTER_VALIDATE_INT);
        $mapping = $this->request->getPost('mapping');
        $selectedRows = json_decode((string) $this->request->getPost('selected_rows'), true);

        if (
            $headerRow === false || $startRow === false || $startRow < 1
            || ($headerRow !== 0 && ($headerRow < 1 || $headerRow >= $startRow))
            || ! is_array($mapping) || ! is_array($selectedRows)
        ) {
            return redirect()->to('/warehouse/chemicals/import')->with('error', 'Konfigurasi import tidak valid.');
        }

        $columnCount = count($rows[0] ?? []);
        $fieldColumns = [];
        foreach (self::IMPORT_FIELDS as $field) {
            $column = filter_var($mapping[$field] ?? null, FILTER_VALIDATE_INT);
            if ($field === 'supplier' && ($column === false || $column === null || $column === -1)) {
                $mapping[$field] = -1;
                continue;
            }
            if ($column === false || $column < 0 || $column >= $columnCount) {
                return redirect()->to('/warehouse/chemicals/import')->with('error', 'Pilih kolom sumber untuk semua field wajib.');
            }
            if ($column >= 0 && in_array($column, $fieldColumns, true)) {
                return redirect()->to('/warehouse/chemicals/import')->with('error', 'Setiap field wajib harus dipetakan ke kolom yang berbeda.');
            }
            if ($column >= 0) {
                $fieldColumns[] = $column;
            }
            $mapping[$field] = $column;
        }

        if (count($selectedRows) > self::IMPORT_MAX_ROWS) {
            return redirect()->to('/warehouse/chemicals/import')->with('error', 'Jumlah baris pilihan melebihi batas import.');
        }

        $selected = [];
        foreach ($selectedRows as $rowNumber) {
            if (! is_int($rowNumber) || $rowNumber < $startRow || ! isset($rows[$rowNumber - 1])) {
                return redirect()->to('/warehouse/chemicals/import')->with('error', 'Pilihan baris import tidak valid.');
            }
            $selected[$rowNumber] = true;
        }

        if ($selected === []) {
            return redirect()->to('/warehouse/chemicals/import')->with('error', 'Pilih setidaknya satu baris untuk diimpor.');
        }

        $existing = [];
        foreach ($this->chemicals->select('part_no')->findAll() as $chemical) {
            $existing[mb_strtoupper(trim((string) $chemical['part_no']))] = true;
        }

        $seen = [];
        $validRows = [];
        $skippedDuplicate = 0;
        $skippedInvalid = 0;
        foreach (array_keys($selected) as $rowNumber) {
            $source = $rows[$rowNumber - 1];
            $data = [];
            foreach (self::IMPORT_FIELDS as $field) {
                $column = $mapping[$field];
                $data[$field] = $column < 0 ? '' : trim((string) ($source[$column] ?? ''));
            }
            $data['part_no'] = mb_strtoupper($data['part_no']);

            $tags = array_values(array_unique(array_filter(array_map(
                static fn(string $tag): string => trim($tag),
                preg_split('/[,;|]+/', $data['usage_tags']) ?: []
            ), static fn(string $tag): bool => $tag !== '')));
            $data['usage_tags'] = implode(', ', $tags);

            $normalizedPartNo = mb_strtoupper($data['part_no']);
            if (isset($existing[$normalizedPartNo]) || isset($seen[$normalizedPartNo])) {
                $skippedDuplicate++;
                continue;
            }
            if (! $this->isValidImportRow($data)) {
                $skippedInvalid++;
                continue;
            }

            $seen[$normalizedPartNo] = true;
            $validRows[] = $data;
        }

        if ($validRows === []) {
            return redirect()->to('/warehouse/chemicals/import')->with(
                'warning',
                "Tidak ada baris valid untuk diimpor. Duplikat dilewati: {$skippedDuplicate}; baris tidak valid: {$skippedInvalid}."
            );
        }

        $db = $this->chemicals->db;
        $db->transBegin();
        try {
            foreach ($validRows as $data) {
                if ($this->chemicals->insert($data) === false) {
                    throw new \RuntimeException('Validasi model menolak salah satu baris import.');
                }
            }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak transaksi import.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Chemical import transaction failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->to('/warehouse/chemicals/import')->with('error', 'Import dibatalkan karena terjadi kesalahan saat menyimpan data.');
        }

        $importedCount = count($validRows);
        $this->discardStagedFile();

        return redirect()->to('/warehouse/chemicals')->with(
            'success',
            "Import selesai. Berhasil: {$importedCount}; duplikat dilewati: {$skippedDuplicate}; baris tidak valid: {$skippedInvalid}."
        );
    }

    public function discardImport()
    {
        $this->discardStagedFile();

        return redirect()->to('/warehouse/chemicals')->with('info', 'Preview import dibatalkan.');
    }

    public function store()
    {
        $data = $this->validatedChemical();
        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->chemicals->insert($data)) {
            return redirect()->back()->withInput()->with('error', 'Data kimia gagal disimpan.');
        }

        return redirect()->to('/warehouse/chemicals')->with('success', 'Data kimia berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->chemicals->find($id)) {
            return redirect()->to('/warehouse/chemicals')->with('error', 'Data kimia tidak ditemukan.');
        }

        $data = $this->validatedChemical($id);
        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! $this->chemicals->update($id, $data)) {
            return redirect()->back()->withInput()->with('error', 'Data kimia gagal diperbarui.');
        }

        return redirect()->to('/warehouse/chemicals')->with('success', 'Data kimia berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (! $this->chemicals->find($id)) {
            return redirect()->to('/warehouse/chemicals')->with('error', 'Data kimia tidak ditemukan.');
        }

        $hasStock = $this->chemicals->db->table('chemical_warehouse_stocks')
            ->where('chemical_id', $id)
            ->countAllResults() > 0;
        $hasMovements = $this->chemicals->db->table('chemical_stock_movements')
            ->where('chemical_id', $id)
            ->countAllResults() > 0;
        $hasPeriodStock = $this->chemicals->db->table('chemical_warehouse_period_stocks')
            ->where('chemical_id', $id)
            ->countAllResults() > 0;
        if ($hasStock || $hasMovements || $hasPeriodStock) {
            return redirect()->to('/warehouse/chemicals')->with(
                'error',
                'Bahan kimia yang sudah memiliki stok atau riwayat transaksi tidak dapat dihapus.'
            );
        }

        if (! $this->chemicals->delete($id)) {
            return redirect()->to('/warehouse/chemicals')->with('error', 'Data kimia gagal dihapus.');
        }

        return redirect()->to('/warehouse/chemicals')->with('success', 'Data kimia berhasil dihapus.');
    }

    private function validatedChemical(?int $id = null): ?array
    {
        $idRule = $id === null ? '' : ',id,' . $id;
        $rules = [
            'part_no'    => 'required|min_length[2]|max_length[50]|is_unique[chemicals.part_no' . $idRule . ']',
            'trade_name' => 'required|min_length[2]|max_length[150]',
            'supplier'   => 'permit_empty|max_length[150]',
        ];

        if (! $this->validate($rules)) {
            return null;
        }

        $partNo = strtoupper(trim((string) $this->request->getPost('part_no')));
        if (preg_match('/^[\pL\pN._\/+@ -]+$/u', $partNo) !== 1) {
            $this->validator->setError('part_no', 'Part No. hanya boleh berisi huruf, angka, spasi, titik, garis bawah, garis miring, tanda plus, tanda minus, atau @.');
            return null;
        }

        $tagInput = $this->request->getPost('usage_tags');
        if (! is_array($tagInput) || $tagInput === []) {
            $this->validator->setError('usage_tags', 'Pilih atau tambahkan setidaknya satu tag penggunaan.');
            return null;
        }

        $tags = [];
        foreach ($tagInput as $tag) {
            if (! is_string($tag)) {
                $this->validator->setError('usage_tags', 'Tag penggunaan tidak valid.');
                return null;
            }

            $tag = trim($tag);
            if ($tag === '') {
                continue;
            }
            if (mb_strlen($tag) > 80) {
                $this->validator->setError('usage_tags', 'Setiap tag penggunaan maksimal 80 karakter.');
                return null;
            }
            $tags[mb_strtolower($tag)] = $tag;
        }

        if ($tags === [] || mb_strlen(implode(', ', $tags)) > 1000) {
            $this->validator->setError('usage_tags', 'Masukkan tag penggunaan yang valid (maksimal 1000 karakter).');
            return null;
        }

        return [
            'part_no'    => $partNo,
            'trade_name' => trim((string) $this->request->getPost('trade_name')),
            'usage_tags' => implode(', ', array_values($tags)),
            'supplier'   => trim((string) $this->request->getPost('supplier')),
            'is_tracked' => $this->request->getPost('is_tracked') ? 1 : 0,
        ];
    }

    private function validatedConversion(): ?array
    {
        $unitInput = $this->request->getPost('unit');
        $kgFactorInput = $this->request->getPost('kg_factor');
        if (
            (! is_string($unitInput) && ! is_numeric($unitInput))
            || (! is_string($kgFactorInput) && ! is_numeric($kgFactorInput))
        ) {
            return null;
        }
        $unit = strtoupper(trim((string) $unitInput));
        $kgFactor = trim((string) $kgFactorInput);
        if (
            mb_strlen($unit) < 1 || mb_strlen($unit) > 20
            || preg_match('/^\d{1,9}(?:\.\d{1,9})?$/', $kgFactor) !== 1
            || (float) $kgFactor <= 0
        ) {
            return null;
        }

        return [
            'unit'      => $unit,
            'kg_factor' => $kgFactor,
        ];
    }

    private function isValidImportRow(array $data): bool
    {
        return $data['part_no'] !== ''
            && mb_strlen($data['part_no']) >= 2
            && mb_strlen($data['part_no']) <= 50
            && preg_match('/^[\pL\pN._\/+@ -]+$/u', $data['part_no']) === 1
            && $data['trade_name'] !== ''
            && mb_strlen($data['trade_name']) <= 150
            && $data['usage_tags'] !== ''
            && mb_strlen($data['usage_tags']) <= 1000
            && mb_strlen($data['supplier']) <= 150
            && count(array_filter(explode(', ', $data['usage_tags']), static fn(string $tag): bool => mb_strlen($tag) > 80)) === 0;
    }

    private function normalizeImportRow(array $source, array $mapping, array $overrides = []): array
    {
        $data = [];
        foreach (self::IMPORT_FIELDS as $field) {
            $column = $mapping[$field];
            $data[$field] = $column < 0 ? '' : trim((string) ($source[$column] ?? ''));
            if (array_key_exists($field, $overrides)) {
                $data[$field] = trim($overrides[$field]);
            }
        }
        $data['part_no'] = mb_strtoupper($data['part_no']);

        $tags = array_values(array_unique(array_filter(array_map(
            static fn(string $tag): string => trim($tag),
            preg_split('/[,;|]+/', $data['usage_tags']) ?: []
        ), static fn(string $tag): bool => $tag !== '')));
        $data['usage_tags'] = implode(', ', $tags);

        return $data;
    }

    /** @return list<list<mixed>> */
    private function loadStagedRows(): array
    {
        $token = session()->get(self::IMPORT_SESSION_KEY);
        if (! is_string($token) || preg_match('/^[a-f0-9]{48}$/', $token) !== 1) {
            return [];
        }

        $path = $this->previewPath($token);
        if (! is_file($path)) {
            session()->remove(self::IMPORT_SESSION_KEY);
            return [];
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException('Gagal membaca data preview import.');
        }
        $rows = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new \UnexpectedValueException('Data preview import bukan daftar baris yang valid.');
        }
        foreach ($rows as $row) {
            if (! is_array($row) || ! array_is_list($row)) {
                throw new \UnexpectedValueException('Data preview import berisi baris yang tidak valid.');
            }
        }

        return $rows;
    }

    private function loadUploadedSheets(): array
    {
        $sheets = session()->get(self::IMPORT_SHEET_SESSION_KEY);

        return is_array($sheets)
            ? array_values(array_filter($sheets, static fn($sheet): bool => is_string($sheet) && $sheet !== ''))
            : [];
    }

    private function uploadedWorkbookPath(): string
    {
        $upload = session()->get(self::IMPORT_UPLOAD_SESSION_KEY);
        if (
            ! is_array($upload) || ! isset($upload['token'], $upload['extension'])
            || ! is_string($upload['token']) || preg_match('/^[a-f0-9]{48}$/', $upload['token']) !== 1
            || ! in_array($upload['extension'], ['xls', 'xlsx', 'csv'], true)
        ) {
            return '';
        }

        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'chemical-imports' . DIRECTORY_SEPARATOR
            . $upload['token'] . '.' . $upload['extension'];
    }

    private function previewPath(string $token): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'chemical-imports' . DIRECTORY_SEPARATOR . $token . '.json';
    }

    private function jobPath(string $token): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'chemical-imports' . DIRECTORY_SEPARATOR . $token . '.job.json';
    }

    private function discardUploadedWorkbook(): void
    {
        $path = $this->uploadedWorkbookPath();
        if ($path !== '' && is_file($path) && ! unlink($path)) {
            log_message('warning', 'Unable to remove staged chemical workbook.');
        }
        session()->remove(self::IMPORT_UPLOAD_SESSION_KEY);
    }

    private function discardImportJobState(): void
    {
        $token = session()->get(self::IMPORT_JOB_SESSION_KEY);
        if (is_string($token) && preg_match('/^[a-f0-9]{48}$/', $token) === 1) {
            $path = $this->jobPath($token);
            if (is_file($path) && ! unlink($path)) {
                log_message('warning', 'Unable to remove chemical import job state.');
            }
        }
        session()->remove(self::IMPORT_JOB_SESSION_KEY);
    }

    private function jsonResponse(array $data, int $statusCode = 200)
    {
        $data['csrfTokenName'] = csrf_token();
        $data['csrfHash'] = csrf_hash();

        return $this->response->setStatusCode($statusCode)->setJSON($data);
    }

    private function discardStagedFile(): void
    {
        $token = session()->get(self::IMPORT_SESSION_KEY);
        if (is_string($token) && preg_match('/^[a-f0-9]{48}$/', $token) === 1) {
            $path = $this->previewPath($token);
            if (is_file($path) && ! unlink($path)) {
                log_message('warning', 'Unable to remove staged chemical import file.');
            }
        }
        session()->remove(self::IMPORT_SESSION_KEY);

        $this->discardImportJobState();
        $this->discardUploadedWorkbook();
        session()->remove(self::IMPORT_SHEET_SESSION_KEY);
        session()->remove(self::IMPORT_SELECTED_SHEET_SESSION_KEY);
    }
}
