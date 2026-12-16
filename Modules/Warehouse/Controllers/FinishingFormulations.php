<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\Files\UploadedFile;
use Modules\Warehouse\Models\FormulationTypeWarehouseSettingsModel;
use Throwable;

class FinishingFormulations extends BaseController
{
    private const HEADERS_TABLE = 'finishing_formulation_headers';
    private const DETAILS_TABLE = 'finishing_formulation_details';
    private const ITEMS_TABLE = 'finishing_formulation_items';
    private const MAX_DOCUMENT_BYTES = 10485760;
    private const DOCUMENT_TYPES = [
        'pdf'  => ['application/pdf'],
        'png'  => ['image/png'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'webp' => ['image/webp'],
    ];
    private string $validationError = '';

    public function index()
    {
        $db = db_connect();
        $warehouses = $db->table('chemical_warehouses')
            ->select('id, code, name')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $settingsModel = new FormulationTypeWarehouseSettingsModel();
        $assignedWarehouses = $settingsModel->getWarehouseIdsForType('finishing');

        // DEBUG: Log data untuk troubleshooting
        log_message('debug', '[FinishingFormulations] Warehouses: ' . json_encode($warehouses));
        log_message('debug', '[FinishingFormulations] AssignedWarehouses: ' . json_encode($assignedWarehouses));

        return $this->render('Modules\Warehouse\Views\finishing_formulations', [
            'title'              => 'Master Formulasi Finishing',
            'warehouses'         => $warehouses,
            'assignedWarehouses' => $assignedWarehouses,
        ]);
    }

    public function warehouseSettings()
    {
        try {
            if (!$this->request->is('post')) {
                return redirect()->back();
            }

            $warehouseId = $this->request->getPost('warehouse_id');
            $warehouseIds = [];
            
            if ($warehouseId !== null && $warehouseId !== '') {
                $warehouseId = (int) $warehouseId;
                if ($warehouseId > 0) {
                    $warehouseIds = [$warehouseId];
                }
            }

            $settingsModel = new FormulationTypeWarehouseSettingsModel();
            $settingsModel->setWarehousesForType('finishing', $warehouseIds);

            // Jika request dari AJAX, return JSON
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'status'  => 'success',
                    'message' => 'Pengaturan visibilitas gudang berhasil disimpan.',
                ]);
            }

            // Jika request normal, redirect dengan flash message
            return redirect()->to('warehouse/finishing-formulations')
                ->with('success', 'Pengaturan visibilitas gudang berhasil diperbarui.');
        } catch (\Exception $e) {
            log_message('error', '[FinishingFormulations::warehouseSettings] ' . $e->getMessage());
            
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Gagal menyimpan pengaturan gudang: ' . $e->getMessage(),
                ]);
            }

            return redirect()->back()
                ->with('error', 'Gagal menyimpan pengaturan gudang.');
        }
    }

    public function datatable()
    {
        $draw = max(0, (int) $this->request->getPost('draw'));
        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $mode = $this->request->getPost('table_mode') === 'header' ? 'header' : 'detail';
        $headerId = max(0, (int) $this->request->getPost('header_id'));
        $searchData = $this->request->getPost('search');
        $search = is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '';
        $orderData = $this->request->getPost('order');
        $order = is_array($orderData) ? ($orderData[0] ?? []) : [];
        $db = db_connect();

        if ($mode === 'header') {
            $source = $this->headerDatatableSource();
            $orderColumns = [
                1 => 'group_name',
                2 => 'process_name',
                3 => 'segment',
                4 => 'note',
                5 => 'part_numbers',
                6 => 'version_count',
            ];
            $where = '';
            $bindings = [];
            if ($search !== '') {
                $where = " WHERE (group_name LIKE ? ESCAPE '!' OR process_name LIKE ? ESCAPE '!' OR segment LIKE ? ESCAPE '!' OR note LIKE ? ESCAPE '!' OR part_numbers LIKE ? ESCAPE '!')";
                $pattern = '%' . $db->escapeLikeString($search) . '%';
                $bindings = array_fill(0, 5, $pattern);
            }
        } else {
            $source = $this->detailDatatableSource();
            $orderColumns = [
                1  => 'part_no',
                2  => 'group_name',
                3  => 'process_name',
                4  => 'segment',
                5  => 'version',
                6  => 'last_used',
                7  => 'status',
                8  => 'tag',
            ];
            $where = '';
            $bindings = [];
            $conditions = [];
            if ($headerId > 0) {
                $conditions[] = 'header_id = ?';
                $bindings[] = $headerId;
            }
            if ($search !== '') {
                $conditions[] = "(part_no LIKE ? ESCAPE '!' OR group_name LIKE ? ESCAPE '!' OR process_name LIKE ? ESCAPE '!' OR segment LIKE ? ESCAPE '!' OR CAST(version AS CHAR) LIKE ? ESCAPE '!' OR last_used LIKE ? ESCAPE '!' OR status LIKE ? ESCAPE '!' OR tag LIKE ? ESCAPE '!' OR item_summary LIKE ? ESCAPE '!' OR total_summary LIKE ? ESCAPE '!')";
                $pattern = '%' . $db->escapeLikeString($search) . '%';
                array_push($bindings, ...array_fill(0, 10, $pattern));
            }
            if ($conditions !== []) {
                $where = ' WHERE ' . implode(' AND ', $conditions);
            }
        }

        $totalRecords = (int) $db->query('SELECT COUNT(*) AS aggregate FROM (' . $source . ') rows_data')->getRow()->aggregate;
        $filteredRecords = (int) $db->query(
            'SELECT COUNT(*) AS aggregate FROM (' . $source . ') rows_data' . $where,
            $bindings
        )->getRow()->aggregate;
        $orderBy = $orderColumns[(int) ($order['column'] ?? 1)] ?? ($mode === 'header' ? 'group_name' : 'part_no');
        $direction = strtolower((string) ($order['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $orderClause = $mode === 'header'
            ? $orderBy . ' ' . $direction . ', process_name ASC, segment ASC'
            : 'group_name ASC, process_name ASC, segment ASC, part_no ASC, version DESC';
        $sql = 'SELECT rows_data.* FROM (' . $source . ') rows_data' . $where . ' ORDER BY ' . $orderClause;
        if ($length !== -1) {
            $sql .= ' LIMIT ' . $start . ', ' . $length;
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $db->query($sql, $bindings)->getResultArray(),
        ]);
    }

    private function headerDatatableSource(): string
    {
        return 'SELECT h.id, h.group_name, h.process_name, h.segment, h.note,
                GROUP_CONCAT(DISTINCT CASE WHEN d.version = (
                    SELECT MAX(latest.version) FROM ' . self::DETAILS_TABLE . ' latest
                    WHERE latest.part_no = d.part_no
                ) THEN d.part_no END ORDER BY d.part_no SEPARATOR ", ") AS part_numbers,
                COUNT(DISTINCT CASE WHEN d.version = (
                    SELECT MAX(latest.version) FROM ' . self::DETAILS_TABLE . ' latest
                    WHERE latest.part_no = d.part_no
                ) THEN d.part_no END) AS part_count,
                COUNT(d.id) AS version_count
            FROM ' . self::HEADERS_TABLE . ' h
            LEFT JOIN ' . self::DETAILS_TABLE . ' d ON d.header_id = h.id
            GROUP BY h.id, h.group_name, h.process_name, h.segment, h.note';
    }

    public function items(int $id)
    {
        $detail = $this->findDetail($id);
        if ($detail === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'error' => 'Versi detail formulasi tidak ditemukan.',
            ]);
        }

        $items = $this->findItems($id);
        $totals = [];
        foreach ($items as $item) {
            $unit = (string) $item['dosage_unit'];
            $totals[$unit] = ($totals[$unit] ?? 0) + (float) $item['dosage'];
        }
        ksort($totals, SORT_NATURAL | SORT_FLAG_CASE);

        $totalRows = [];
        foreach ($totals as $unit => $amount) {
            $totalRows[] = [
                'unit'   => $unit,
                'amount' => rtrim(rtrim(number_format($amount, 4, '.', ''), '0'), '.'),
            ];
        }

        return $this->response->setJSON([
            'part_no'     => $detail['part_no'],
            'version'     => (int) $detail['version'],
            'group_name'  => $detail['group_name'],
            'process_name'=> $detail['process_name'],
            'segment'     => $detail['segment'],
            'note'        => $detail['note'],
            'status'      => $detail['status'],
            'tag'         => $detail['tag'],
            'last_used'   => $detail['last_used'],
            'has_document'=> ! empty($detail['document_path']),
            'items'       => $items,
            'totals'      => $totalRows,
        ]);
    }

    private function detailDatatableSource(): string
    {
        return 'SELECT d.id AS detail_version_id, d.header_id, d.part_no, h.group_name, h.process_name, h.segment,
                d.version, d.last_used, d.status, d.tag, d.document_path,
                (SELECT GROUP_CONCAT(COALESCE(c.trade_name, c.part_no) ORDER BY i.sequence SEPARATOR ", ")
                    FROM ' . self::ITEMS_TABLE . ' i JOIN chemicals c ON c.id = i.chemical_id
                    WHERE i.detail_version_id = d.id) AS item_summary,
                (SELECT GROUP_CONCAT(DISTINCT CONCAT(
                        TRIM(TRAILING "." FROM TRIM(TRAILING "0" FROM CAST((
                            SELECT ROUND(SUM(i2.dosage), 4) FROM ' . self::ITEMS_TABLE . ' i2
                            WHERE i2.detail_version_id = d.id AND i2.dosage_unit = i.dosage_unit
                        ) AS CHAR))),
                        " ", i.dosage_unit
                    ) ORDER BY i.dosage_unit SEPARATOR ", ")
                    FROM ' . self::ITEMS_TABLE . ' i
                    WHERE i.detail_version_id = d.id) AS total_summary,
                CASE WHEN d.version = (
                    SELECT MAX(latest.version) FROM ' . self::DETAILS_TABLE . ' latest
                    WHERE latest.part_no = d.part_no
                ) THEN 1 ELSE 0 END AS is_current
            FROM ' . self::DETAILS_TABLE . ' d
            JOIN ' . self::HEADERS_TABLE . ' h ON h.id = d.header_id';
    }

    public function dyeing()
    {
        return $this->render('Modules\Warehouse\Views\dyeing_formulations', [
            'title' => 'Formulasi Dyeing',
        ]);
    }

    public function create(?int $headerId = null)
    {
        $header = null;
        if ($headerId !== null) {
            $header = db_connect()->table(self::HEADERS_TABLE)
                ->where('id', $headerId)
                ->get()
                ->getRowArray();
            if ($header === null) {
                return redirect()->to('/warehouse/finishing-formulations')
                    ->with('error', 'Header formulasi tidak ditemukan.');
            }
        }

        return $this->renderForm(null, [], 'Tambah Formulasi Finishing', $header);
    }

    public function partNos()
    {
        $groupName = $this->request->getGet('group_name');
        if (! is_string($groupName) || trim($groupName) === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'Group Name wajib dipilih.',
            ]);
        }
        $groupName = trim($groupName);

        $partNo = $this->request->getGet('part_no');
        if ($partNo !== null && ! is_string($partNo)) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'Part No tidak valid.',
            ]);
        }

        if (is_string($partNo) && trim($partNo) !== '') {
            $latest = $this->latestPartsQuery($groupName)
                ->where('d.part_no', strtoupper(trim($partNo)))
                ->get()
                ->getRowArray();
            if ($latest === null) {
                return $this->response->setStatusCode(404)->setJSON([
                    'error' => 'Part No tidak ditemukan untuk Group Name ini.',
                ]);
            }

            return $this->response->setJSON(['data' => $latest]);
        }

        return $this->response->setJSON([
            'data' => $this->latestPartsQuery($groupName)->get()->getResultArray(),
        ]);
    }

    public function edit(int $id)
    {
        $formulation = $this->findDetail($id);
        if ($formulation === null) {
            return redirect()->to('/warehouse/finishing-formulations')->with('error', 'Detail formulasi tidak ditemukan.');
        }
        if ($this->hasNewerVersion($formulation)) {
            return redirect()->to('/warehouse/finishing-formulations')->with('error', 'Hanya versi terbaru yang dapat diperbarui.');
        }

        return $this->renderForm($formulation, $this->findItems($id), 'Buat Versi Baru Formulasi');
    }

    public function copyAsNew(int $id)
    {
        $formulation = $this->findDetail($id);
        if ($formulation === null) {
            return redirect()->to('/warehouse/finishing-formulations')
                ->with('error', 'Detail formulasi tidak ditemukan.');
        }

        return $this->renderForm(
            $formulation,
            $this->findItems($id),
            'Salin Formulasi sebagai Baru',
            null,
            false,
            true
        );
    }

    public function store()
    {
        $data = $this->validatedFormulation();
        if ($data === null) {
            return redirect()->back()->withInput()->with('error', $this->validationError);
        }

        $documentPath = $this->storeDocument();
        if ($documentPath === false) {
            return redirect()->back()->withInput()->with('error', $this->validationError);
        }

        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $userId = (int) session()->get('user_id');
        $db->transBegin();
        try {
            $existing = $db->query(
                'SELECT d.*, h.group_name
                 FROM ' . self::DETAILS_TABLE . ' d
                 JOIN ' . self::HEADERS_TABLE . ' h ON h.id = d.header_id
                 WHERE d.part_no = ?
                 ORDER BY d.version DESC
                 LIMIT 1 FOR UPDATE',
                [$data['part_no']]
            )->getRowArray();
            if ($existing !== null && $existing['group_name'] !== $data['group_name']) {
                throw new \DomainException('Part No tersebut sudah digunakan pada Group Name lain.');
            }
            if ($existing !== null && $data['source_version'] !== (int) $existing['version']) {
                throw new \DomainException('Versi Part No sudah berubah. Muat ulang pilihan Part No sebelum menyimpan.');
            }

            $headerId = $this->findOrCreateHeader($data, $userId, $now);
            $version = $existing === null ? 1 : (int) $existing['version'] + 1;
            $db->table(self::DETAILS_TABLE)->insert([
                'header_id'     => $headerId,
                'part_no'       => $data['part_no'],
                'version'       => $version,
                'status'        => $data['status'],
                'document_path' => $documentPath ?? ($existing['document_path'] ?? null),
                'tag'           => $data['tag'],
                'last_used'     => null,
                'created_by'    => $userId,
                'updated_by'    => $userId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $detailId = (int) $db->insertID();
            $this->insertItems($detailId, $data['items']);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan formulasi.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            $this->removeStoredDocument($documentPath);
            if ($exception instanceof \DomainException) {
                return redirect()->back()->withInput()->with('error', $exception->getMessage());
            }
            log_message('error', 'Finishing formulation create failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Formulasi gagal disimpan.');
        }

        return redirect()->to('/warehouse/finishing-formulations')
            ->with('success', 'Formulasi finishing berhasil disimpan sebagai versi ' . $version . '.');
    }

    public function update(int $id)
    {
        $data = $this->validatedFormulation();
        if ($data === null) {
            return redirect()->back()->withInput()->with('error', $this->validationError);
        }

        $db = db_connect();
        $documentPath = $this->storeDocument();
        if ($documentPath === false) {
            return redirect()->back()->withInput()->with('error', $this->validationError);
        }

        $now = date('Y-m-d H:i:s');
        $userId = (int) session()->get('user_id');
        $db->transBegin();
        try {
            $existing = $db->query(
                'SELECT * FROM ' . self::DETAILS_TABLE . ' WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();
            if ($existing === null) {
                throw new \DomainException('Detail formulasi tidak ditemukan.');
            }
            if ($this->hasNewerVersion($existing)) {
                throw new \DomainException('Versi formulasi sudah diperbarui oleh pengguna lain. Muat ulang halaman.');
            }
            if ($data['part_no'] !== $existing['part_no']) {
                throw new \DomainException('Part No tidak dapat diubah saat membuat versi baru.');
            }

            $headerId = $this->findOrCreateHeader($data, $userId, $now);
            $newVersion = (int) $existing['version'] + 1;
            $db->table(self::DETAILS_TABLE)->insert([
                'header_id'     => $headerId,
                'part_no'       => $existing['part_no'],
                'version'       => $newVersion,
                'status'        => $data['status'],
                'document_path' => $documentPath ?? $existing['document_path'],
                'tag'           => $data['tag'],
                'last_used'     => $existing['last_used'],
                'created_by'    => $userId,
                'updated_by'    => $userId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $detailVersionId = (int) $db->insertID();
            $this->insertItems($detailVersionId, $data['items']);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak perubahan formulasi.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            $this->removeStoredDocument($documentPath);
            if ($exception instanceof \DomainException) {
                if ($exception->getMessage() === 'Detail formulasi tidak ditemukan.') {
                    return redirect()->to('/warehouse/finishing-formulations')->with('error', $exception->getMessage());
                }

                return redirect()->back()->withInput()->with('error', $exception->getMessage());
            }
            log_message('error', 'Finishing formulation update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Perubahan formulasi gagal disimpan.');
        }

        return redirect()->to('/warehouse/finishing-formulations')->with('success', 'Formulasi disimpan sebagai versi ' . $newVersion . '.');
    }

    public function history(int $id)
    {
        $formulation = $this->findDetail($id);
        if ($formulation === null) {
            return redirect()->to('/warehouse/finishing-formulations')->with('error', 'Detail formulasi tidak ditemukan.');
        }

        $versions = db_connect()->table(self::DETAILS_TABLE . ' d')
            ->select('d.*, h.group_name, h.process_name, h.segment, h.note, u.full_name AS changed_by_name')
            ->join(self::HEADERS_TABLE . ' h', 'h.id = d.header_id')
            ->join('users u', 'u.id = d.updated_by', 'left')
            ->where('d.part_no', $formulation['part_no'])
            ->orderBy('d.version', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($versions as &$version) {
            $version['items'] = $this->findItems((int) $version['id']);
        }

        return $this->render('Modules\Warehouse\Views\finishing_formulation_history', [
            'title'       => 'Riwayat Formulasi Finishing',
            'formulation' => $formulation,
            'versions'    => $versions,
        ]);
    }

    public function document(int $id, int $version = 0)
    {
        $db = db_connect();
        $query = $db->table(self::DETAILS_TABLE)->select('part_no, document_path')->where('id', $id)->get()->getRowArray();
        if ($query !== null && $version > 0) {
            $query = $db->table(self::DETAILS_TABLE)
                ->select('document_path')
                ->where('part_no', $query['part_no'])
                ->where('version', $version)
                ->get()
                ->getRowArray();
        }
        if ($query === null || ! is_string($query['document_path'] ?? null)) {
            return redirect()->back()->with('error', 'Dokumen formulasi tidak ditemukan.');
        }

        $fileName = $query['document_path'];
        if (preg_match('/^[a-f0-9]{32}\.(pdf|png|jpe?g|webp)$/', $fileName) !== 1) {
            return redirect()->back()->with('error', 'Path dokumen tidak valid.');
        }
        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'finishing-formulations' . DIRECTORY_SEPARATOR . $fileName;
        if (! is_file($path)) {
            return redirect()->back()->with('error', 'File dokumen tidak tersedia.');
        }

        return $this->response->download($path, null)->setFileName(
            'finishing-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $query['part_no'])
            . '-v' . ($version ?: $this->detailVersion($id))
            . '.' . pathinfo($fileName, PATHINFO_EXTENSION)
        );
    }

    private function detailVersion(int $id): int
    {
        return (int) (db_connect()->table(self::DETAILS_TABLE)->select('version')->where('id', $id)->get()->getRowArray()['version'] ?? 1);
    }

    private function findDetail(int $id): ?array
    {
        return db_connect()->table(self::DETAILS_TABLE . ' d')
            ->select('d.*, h.group_name, h.process_name, h.segment, h.note')
            ->join(self::HEADERS_TABLE . ' h', 'h.id = d.header_id')
            ->where('d.id', $id)
            ->get()
            ->getRowArray();
    }

    private function findItems(int $detailVersionId): array
    {
        return db_connect()->table(self::ITEMS_TABLE . ' i')
            ->select('i.chemical_id, i.dosage, i.dosage_unit, i.sequence, c.part_no, c.trade_name')
            ->join('chemicals c', 'c.id = i.chemical_id')
            ->where('i.detail_version_id', $detailVersionId)
            ->orderBy('i.sequence', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function hasNewerVersion(array $detail): bool
    {
        return db_connect()->table(self::DETAILS_TABLE)
            ->where('part_no', $detail['part_no'])
            ->where('version >', (int) $detail['version'])
            ->countAllResults() > 0;
    }

    private function findOrCreateHeader(array $data, int $userId, string $now): int
    {
        $db = db_connect();
        $existing = $db->table(self::HEADERS_TABLE)
            ->where('group_name', $data['group_name'])
            ->where('process_name', $data['process_name'])
            ->where('segment', $data['segment'])
            ->where('note', $data['note'])
            ->get()
            ->getRowArray();
        if ($existing !== null) {
            return (int) $existing['id'];
        }

        $db->table(self::HEADERS_TABLE)->insert([
            'group_name'   => $data['group_name'],
            'process_name' => $data['process_name'],
            'segment'      => $data['segment'],
            'note'         => $data['note'],
            'created_by'   => $userId,
            'updated_by'   => $userId,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        return (int) $db->insertID();
    }

    private function renderForm(
        ?array $formulation,
        array $items,
        string $title,
        ?array $initialHeader = null,
        ?bool $isEdit = null,
        bool $copyAsNew = false
    )
    {
        $db = db_connect();
        $chemicals = $db->table('chemicals')
            ->select('id, part_no, trade_name, usage_tags')
            ->orderBy('part_no', 'ASC')
            ->get()
            ->getResultArray();
        $headers = $db->table(self::HEADERS_TABLE)
            ->select('group_name, process_name, segment')
            ->orderBy('group_name', 'ASC')
            ->orderBy('process_name', 'ASC')
            ->get()
            ->getResultArray();
        $tags = $db->table(self::DETAILS_TABLE)
            ->distinct()
            ->select('tag')
            ->where('tag !=', '')
            ->orderBy('tag', 'ASC')
            ->get()
            ->getResultArray();
        $dosageUnits = ['g/L', '%', '% owf', 'g/m2', 'g/m²', 'ml/L', 'KG', 'G', 'L', 'ML', 'PCS', 'UNIT'];
        foreach (['chemical_warehouse_stocks', 'chemical_warehouse_period_stocks'] as $stockTable) {
            $units = $db->table($stockTable)
                ->distinct()
                ->select('unit')
                ->orderBy('unit', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($units as $row) {
                $unit = strtoupper(trim((string) $row['unit']));
                if ($unit !== '') {
                    $dosageUnits[] = $unit;
                }
            }
        }
        $usedDosageUnits = $db->table(self::ITEMS_TABLE)
            ->distinct()
            ->select('dosage_unit')
            ->where('dosage_unit !=', '')
            ->orderBy('dosage_unit', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($usedDosageUnits as $row) {
            $dosageUnits[] = (string) $row['dosage_unit'];
        }
        foreach ($items as $item) {
            if (! empty($item['dosage_unit'])) {
                $dosageUnits[] = (string) $item['dosage_unit'];
            }
        }
        $dosageUnits = array_values(array_unique($dosageUnits));
        sort($dosageUnits, SORT_NATURAL | SORT_FLAG_CASE);
        $selectedGroupName = trim((string) old('group_name', $initialHeader['group_name'] ?? ''));
        $partNos = $selectedGroupName === '' ? [] : $this->latestPartsQuery($selectedGroupName)->get()->getResultArray();

        return $this->render('Modules\Warehouse\Views\finishing_formulation_form', [
            'title'        => $title,
            'formulation'  => $formulation,
            'initialHeader' => $initialHeader,
            'items'        => $items,
            'chemicals'    => $chemicals,
            'groupNames'   => array_values(array_unique(array_column($headers, 'group_name'))),
            'processNames' => array_values(array_unique(array_merge(
                ['Coating', 'Coating Foam', 'Dipping', 'Dipping 1', 'Dipping 2', 'SG', 'SRT', 'RF', 'Spray'],
                array_column($headers, 'process_name')
            ))),
            'segments'     => array_values(array_unique(array_merge(
                ['Automotive', 'Interior', 'Springbed', 'SR10'],
                array_column($headers, 'segment')
            ))),
            'tags'         => array_values(array_unique(array_merge(
                ['Produksi', 'Litbang', 'Sampling'],
                array_column($tags, 'tag')
            ))),
            'dosageUnits'  => $dosageUnits,
            'partNos'      => $partNos,
            'isEdit'       => $isEdit ?? $formulation !== null,
            'copyAsNew'    => $copyAsNew,
        ]);
    }

    private function latestPartsQuery(string $groupName)
    {
        return db_connect()->table(self::DETAILS_TABLE . ' d')
            ->select('d.id, UPPER(d.part_no) AS part_no, d.version, d.status, d.tag, d.document_path', false)
            ->join(self::HEADERS_TABLE . ' h', 'h.id = d.header_id')
            ->where('h.group_name', $groupName)
            ->where(
                'd.version = (SELECT MAX(latest.version) FROM ' . self::DETAILS_TABLE . ' latest WHERE latest.part_no = d.part_no)',
                null,
                false
            )
            ->orderBy('d.part_no', 'ASC');
    }

    private function validatedFormulation(): ?array
    {
        $partNo = strtoupper(trim($this->postString('part_no')));
        $groupName = trim($this->postString('group_name'));
        $processName = trim($this->postString('process_name'));
        $segment = trim($this->postString('segment'));
        $tag = trim($this->postString('tag'));
        $note = trim($this->postString('note'));
        $status = trim($this->postString('status'));
        $sourceVersionInput = $this->postString('source_version');
        $sourceVersion = $sourceVersionInput === '' ? null : filter_var($sourceVersionInput, FILTER_VALIDATE_INT);
        if (
            $partNo === '' || mb_strlen($partNo) > 50
            || $groupName === '' || mb_strlen($groupName) > 100
            || $processName === '' || mb_strlen($processName) > 150
            || mb_strlen($segment) > 100
            || $tag === '' || mb_strlen($tag) > 100
            || mb_strlen($note) > 5000
            || ($sourceVersionInput !== '' && ($sourceVersion === false || $sourceVersion < 1))
            || ! in_array($status, ['active', 'inactive'], true)
        ) {
            $this->validationError = 'Lengkapi Part No, Group Name, Process Name, Tag, Status, dan pastikan panjang setiap field valid.';
            return null;
        }

        $chemicalIds = $this->request->getPost('chemical_id');
        $dosages = $this->request->getPost('dosage');
        $units = $this->request->getPost('dosage_unit');
        if (! is_array($chemicalIds) || ! is_array($dosages) || ! is_array($units) || count($chemicalIds) < 1 || count($chemicalIds) > 100 || count($chemicalIds) !== count($dosages) || count($chemicalIds) !== count($units)) {
            $this->validationError = 'Tambahkan minimal satu bahan kimia dan maksimal 100 baris resep.';
            return null;
        }
        $items = [];
        foreach ($chemicalIds as $index => $chemicalIdInput) {
            if (! is_scalar($chemicalIdInput) || ! is_scalar($dosages[$index] ?? null) || ! is_scalar($units[$index] ?? null)) {
                $this->validationError = 'Data komposisi kimia tidak valid.';
                return null;
            }
            $chemicalId = filter_var($chemicalIdInput, FILTER_VALIDATE_INT);
            $dosage = trim((string) ($dosages[$index] ?? ''));
            $unit = trim((string) ($units[$index] ?? ''));
            if (
                $chemicalId === false || $chemicalId < 1
                || preg_match('/^\d{1,12}(?:\.\d{1,4})?$/', $dosage) !== 1
                || (float) $dosage <= 0
                || $unit === '' || mb_strlen($unit) > 30
            ) {
                $this->validationError = 'Bahan kimia, dosis positif, dan satuan dosis wajib diisi dengan benar.';
                return null;
            }
            $items[] = [
                'chemical_id' => (int) $chemicalId,
                'dosage'      => $dosage,
                'dosage_unit' => $unit,
                'sequence'    => count($items) + 1,
            ];
        }

        $knownChemicals = db_connect()->table('chemicals')
            ->select('id')
            ->whereIn('id', array_column($items, 'chemical_id'))
            ->countAllResults();
        if ($knownChemicals !== count(array_unique(array_column($items, 'chemical_id')))) {
            $this->validationError = 'Salah satu bahan kimia tidak ditemukan.';
            return null;
        }

        return [
            'part_no'     => $partNo,
            'group_name'  => $groupName,
            'process_name'=> $processName,
            'segment'     => $segment,
            'note'        => $note,
            'status'      => $status,
            'tag'         => $tag,
            'source_version' => $sourceVersion === false ? null : $sourceVersion,
            'items'       => $items,
            'warehouses'  => $this->request->getPost('warehouses'),
        ];
    }

    private function storeDocument(): string|false|null
    {
        $file = $this->request->getFile('document');
        if (! $file instanceof UploadedFile || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $file->isValid() || $file->hasMoved()) {
            $this->validationError = 'File dokumen gagal diunggah.';
            return false;
        }

        $extension = strtolower($file->getClientExtension());
        $mime = $file->getMimeType();
        if (! isset(self::DOCUMENT_TYPES[$extension]) || ! in_array($mime, self::DOCUMENT_TYPES[$extension], true)) {
            $this->validationError = 'Dokumen harus berupa PDF, PNG, JPG, JPEG, atau WEBP.';
            return false;
        }
        if ($file->getSize() > self::MAX_DOCUMENT_BYTES) {
            $this->validationError = 'Ukuran dokumen maksimal 10 MB.';
            return false;
        }

        $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'finishing-formulations';
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            $this->validationError = 'Folder penyimpanan dokumen tidak dapat dibuat.';
            return false;
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        try {
            if (! $file->move($directory, $fileName)) {
                $this->validationError = 'Dokumen gagal disimpan.';
                return false;
            }
        } catch (Throwable $exception) {
            log_message('error', 'Finishing formulation document upload failed: {message}', ['message' => $exception->getMessage()]);
            $this->validationError = 'Dokumen gagal disimpan.';
            return false;
        }

        return $fileName;
    }

    private function insertItems(int $detailVersionId, array $items): void
    {
        foreach ($items as $item) {
            $item['detail_version_id'] = $detailVersionId;
            db_connect()->table(self::ITEMS_TABLE)->insert($item);
        }
    }

    private function removeStoredDocument(string|false|null $documentPath): void
    {
        if (! is_string($documentPath)) {
            return;
        }
        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'finishing-formulations' . DIRECTORY_SEPARATOR . $documentPath;
        if (is_file($path) && ! unlink($path)) {
            log_message('warning', 'Unable to remove uncommitted finishing formulation document.');
        }
    }

    private function postString(string $key): string
    {
        $value = $this->request->getPost($key);
        return is_string($value) ? $value : '';
    }
}
