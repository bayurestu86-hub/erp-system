<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class FinishingFormulations extends BaseController
{
    private const TABLE = 'chemical_finishing_formulations';
    private const ITEMS_TABLE = 'chemical_finishing_formulation_items';
    private const VERSIONS_TABLE = 'chemical_finishing_formulation_versions';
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
        return $this->render('Modules\Warehouse\Views\finishing_formulations', [
            'title' => 'Master Formulasi Finishing',
        ]);
    }

    public function datatable()
    {
        $draw = max(0, (int) $this->request->getPost('draw'));
        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $tableMode = $this->request->getPost('table_mode') === 'group' ? 'group' : 'all';
        $searchData = $this->request->getPost('search');
        $search = is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '';
        $orderData = $this->request->getPost('order');
        $order = is_array($orderData) ? ($orderData[0] ?? []) : [];
        $orderColumns = [
            1  => 'part_no',
            2  => 'group_name',
            3  => 'process_name',
            4  => 'segment',
            5  => 'version',
            6  => 'last_used',
            7  => 'status',
            8  => 'tag',
            9  => 'item_summary',
            10 => 'total_summary',
        ];
        $orderBy = $orderColumns[(int) ($order['column'] ?? 1)] ?? 'part_no';
        $orderDirection = strtolower((string) ($order['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $db = db_connect();

        $source = $this->datatableSource($tableMode === 'all');
        $totalRecords = (int) $db->query('SELECT COUNT(*) AS aggregate FROM (' . $source . ') version_rows')->getRow()->aggregate;
        $where = '';
        $bindings = [];
        if ($search !== '') {
            $where = " WHERE (part_no LIKE ? ESCAPE '!' OR group_name LIKE ? ESCAPE '!' OR process_name LIKE ? ESCAPE '!' OR segment LIKE ? ESCAPE '!' OR CAST(version AS CHAR) LIKE ? ESCAPE '!' OR last_used LIKE ? ESCAPE '!' OR status LIKE ? ESCAPE '!' OR tag LIKE ? ESCAPE '!' OR item_summary LIKE ? ESCAPE '!' OR total_summary LIKE ? ESCAPE '!')";
            $pattern = '%' . $db->escapeLikeString($search) . '%';
            $bindings = array_fill(0, 10, $pattern);
        }

        $filteredRecords = (int) $db->query(
            'SELECT COUNT(*) AS aggregate FROM (' . $source . ') version_rows' . $where,
            $bindings
        )->getRow()->aggregate;
        $orderClause = $tableMode === 'group'
            ? 'group_name ASC, ' . $orderBy . ' ' . $orderDirection . ', part_no ASC, version DESC'
            : $orderBy . ' ' . $orderDirection . ', group_name ASC, part_no ASC, version DESC';
        $sql = 'SELECT version_rows.* FROM (' . $source . ') version_rows' . $where . ' ORDER BY ' . $orderClause;
        if ($length !== -1) {
            $sql .= ' LIMIT ' . $start . ', ' . $length;
        }
        $formulations = $db->query($sql, $bindings)->getResultArray();

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $formulations,
            'tableMode'       => $tableMode,
        ]);
    }

    private function datatableSource(bool $includeHistory): string
    {
        $current = 'SELECT f.id, f.part_no, f.group_name, f.process_name, f.segment, f.version, f.last_used, f.status, f.tag, f.document_path,
                (SELECT GROUP_CONCAT(COALESCE(c.trade_name, c.part_no) ORDER BY i.sequence SEPARATOR ", ")
                    FROM ' . self::ITEMS_TABLE . ' i JOIN chemicals c ON c.id = i.chemical_id
                    WHERE i.formulation_id = f.id) AS item_summary,
                (SELECT GROUP_CONCAT(DISTINCT CONCAT(
                        TRIM(TRAILING "." FROM TRIM(TRAILING "0" FROM CAST((
                            SELECT SUM(i2.dosage) FROM ' . self::ITEMS_TABLE . ' i2
                            WHERE i2.formulation_id = f.id AND i2.dosage_unit = i.dosage_unit
                        ) AS CHAR))),
                        " ", i.dosage_unit
                    ) ORDER BY i.dosage_unit SEPARATOR ", ")
                    FROM ' . self::ITEMS_TABLE . ' i
                    WHERE i.formulation_id = f.id) AS total_summary,
                1 AS is_current
            FROM ' . self::TABLE . ' f';

        if (! $includeHistory) {
            return $current;
        }

        $history = 'SELECT f.id,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.part_no")) AS part_no,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.group_name")) AS group_name,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.process_name")) AS process_name,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.segment")) AS segment,
                v.version,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.last_used")) AS last_used,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.status")) AS status,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.tag")) AS tag,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.document_path")) AS document_path,
                JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.item_summary")) AS item_summary,
                COALESCE(
                    JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.total_summary")),
                    JSON_UNQUOTE(JSON_EXTRACT(v.snapshot_json, "$.total_dosage"))
                ) AS total_summary,
                0 AS is_current
            FROM ' . self::VERSIONS_TABLE . ' v
            JOIN ' . self::TABLE . ' f ON f.id = v.formulation_id';

        return $current . ' UNION ALL ' . $history;
    }

    public function dyeing()
    {
        return $this->render('Modules\Warehouse\Views\dyeing_formulations', [
            'title' => 'Formulasi Dyeing',
        ]);
    }

    public function create()
    {
        return $this->renderForm(null, [], 'Tambah Formulasi Finishing');
    }

    public function edit(int $id)
    {
        $formulation = db_connect()->table(self::TABLE)->where('id', $id)->get()->getRowArray();
        if ($formulation === null) {
            return redirect()->to('/warehouse/finishing-formulations')->with('error', 'Formulasi tidak ditemukan.');
        }

        $items = db_connect()->table(self::ITEMS_TABLE . ' i')
            ->select('i.chemical_id, i.dosage, i.dosage_unit, i.sequence, c.part_no, c.trade_name')
            ->join('chemicals c', 'c.id = i.chemical_id')
            ->where('i.formulation_id', $id)
            ->orderBy('i.sequence', 'ASC')
            ->get()
            ->getResultArray();

        return $this->renderForm($formulation, $items, 'Ubah Formulasi Finishing');
    }

    public function store()
    {
        $data = $this->validatedFormulation();
        if ($data === null) {
            return redirect()->back()->withInput()->with('error', $this->validationError);
        }
        if (db_connect()->table(self::TABLE)->where('part_no', $data['part_no'])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Part No sudah digunakan.');
        }

        $documentPath = $this->storeDocument();
        if ($documentPath === false) {
            return redirect()->back()->withInput()->with('error', $this->validationError);
        }

        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        try {
            $db->table(self::TABLE)->insert([
                'part_no'           => $data['part_no'],
                'group_name'        => $data['group_name'],
                'process_name'      => $data['process_name'],
                'segment'           => $data['segment'],
                'application_method'=> $data['process_name'],
                'note'              => $data['note'],
                'status'            => $data['status'],
                'tag'               => $data['tag'],
                'document_path'     => $documentPath,
                'version'           => $data['version'],
                'created_by'        => (int) session()->get('user_id'),
                'updated_by'        => (int) session()->get('user_id'),
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $id = (int) $db->insertID();
            $this->replaceItems($id, $data['items']);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan formulasi.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            $this->removeStoredDocument($documentPath);
            log_message('error', 'Finishing formulation create failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Formulasi gagal disimpan.');
        }

        return redirect()->to('/warehouse/finishing-formulations')->with('success', 'Formulasi finishing berhasil ditambahkan.');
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
        $db->transBegin();
        try {
            $existing = $db->query('SELECT * FROM ' . self::TABLE . ' WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if ($existing === null) {
                throw new \DomainException('Formulasi tidak ditemukan.');
            }
            if ($db->table(self::TABLE)->where('part_no', $data['part_no'])->where('id !=', $id)->countAllResults() > 0) {
                throw new \DomainException('Part No sudah digunakan.');
            }

            $oldItems = $db->table(self::ITEMS_TABLE . ' i')
                ->select('i.chemical_id, c.part_no, c.trade_name, i.dosage, i.dosage_unit, i.sequence')
                ->join('chemicals c', 'c.id = i.chemical_id')
                ->where('i.formulation_id', $id)
                ->orderBy('i.sequence', 'ASC')
                ->get()
                ->getResultArray();
            $itemSummary = implode(', ', array_filter(array_map(
                static fn (array $item): string => (string) ($item['trade_name'] ?: $item['part_no']),
                $oldItems
            )));
            $snapshot = [
                'part_no'            => $existing['part_no'],
                'group_name'         => $existing['group_name'],
                'process_name'       => $existing['process_name'],
                'segment'            => $existing['segment'],
                'application_method' => $existing['application_method'],
                'note'               => $existing['note'],
                'status'             => $existing['status'],
                'tag'                => $existing['tag'],
                'version'            => (int) $existing['version'],
                'last_used'          => $existing['last_used'],
                'document_path'      => $existing['document_path'],
                'item_summary'       => $itemSummary,
                'total_summary'      => $this->formatDosageTotals($oldItems),
                'items'              => $oldItems,
            ];
            if ((int) $data['version'] === (int) $existing['version']) {
                throw new \DomainException('Nomor versi baru harus berbeda dari versi saat ini.');
            }
            if ($db->table(self::VERSIONS_TABLE)
                ->where('formulation_id', $id)
                ->where('version', $data['version'])
                ->countAllResults() > 0) {
                throw new \DomainException('Nomor versi tersebut sudah pernah digunakan.');
            }
            $db->table(self::VERSIONS_TABLE)->insert([
                'formulation_id' => $id,
                'version'        => (int) $existing['version'],
                'snapshot_json'  => json_encode($snapshot, JSON_THROW_ON_ERROR),
                'changed_by'     => (int) session()->get('user_id'),
                'created_at'     => $now,
            ]);
            $db->table(self::TABLE)->where('id', $id)->update([
                'part_no'            => $data['part_no'],
                'group_name'         => $data['group_name'],
                'process_name'       => $data['process_name'],
                'segment'            => $data['segment'],
                'application_method' => $data['process_name'],
                'note'               => $data['note'],
                'status'             => $data['status'],
                'tag'                => $data['tag'],
                'document_path'      => $documentPath ?? $existing['document_path'],
                'version'            => $data['version'],
                'updated_by'         => (int) session()->get('user_id'),
                'updated_at'         => $now,
            ]);
            $this->replaceItems($id, $data['items']);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak perubahan formulasi.');
            }
            $db->transCommit();
        } catch (Throwable $exception) {
            $db->transRollback();
            $this->removeStoredDocument($documentPath);
            if ($exception instanceof \DomainException) {
                if ($exception->getMessage() === 'Formulasi tidak ditemukan.') {
                    return redirect()->to('/warehouse/finishing-formulations')->with('error', $exception->getMessage());
                }

                return redirect()->back()->withInput()->with('error', $exception->getMessage());
            }
            log_message('error', 'Finishing formulation update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Perubahan formulasi gagal disimpan.');
        }

        return redirect()->to('/warehouse/finishing-formulations')->with('success', 'Formulasi disimpan sebagai versi ' . $data['version'] . '.');
    }

    public function history(int $id)
    {
        $formulation = db_connect()->table(self::TABLE)->where('id', $id)->get()->getRowArray();
        if ($formulation === null) {
            return redirect()->to('/warehouse/finishing-formulations')->with('error', 'Formulasi tidak ditemukan.');
        }
        $versions = db_connect()->table(self::VERSIONS_TABLE . ' v')
            ->select('v.*, u.full_name AS changed_by_name')
            ->join('users u', 'u.id = v.changed_by', 'left')
            ->where('v.formulation_id', $id)
            ->orderBy('v.version', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($versions as &$version) {
            $version['snapshot'] = json_decode((string) $version['snapshot_json'], true);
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
        if ($version === 0) {
            $row = $db->table(self::TABLE)->select('document_path')->where('id', $id)->get()->getRowArray();
        } else {
            $row = $db->table(self::VERSIONS_TABLE)
                ->select('snapshot_json')
                ->where('formulation_id', $id)
                ->where('version', $version)
                ->get()
                ->getRowArray();
            if ($row !== null) {
                $snapshot = json_decode((string) $row['snapshot_json'], true);
                $row = is_array($snapshot) ? ['document_path' => ($snapshot['document_path'] ?? null)] : null;
            }
        }
        if ($row === null || ! is_string($row['document_path'] ?? null)) {
            return redirect()->back()->with('error', 'Dokumen formulasi tidak ditemukan.');
        }

        $fileName = $row['document_path'];
        if (preg_match('/^[a-f0-9]{32}\.(pdf|png|jpe?g|webp)$/', $fileName) !== 1) {
            return redirect()->back()->with('error', 'Path dokumen tidak valid.');
        }
        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'finishing-formulations' . DIRECTORY_SEPARATOR . $fileName;
        if (! is_file($path)) {
            return redirect()->back()->with('error', 'File dokumen tidak tersedia.');
        }

        return $this->response->download($path, null)->setFileName('finishing-' . $id . '-v' . ($version ?: 'current') . '.' . pathinfo($fileName, PATHINFO_EXTENSION));
    }

    private function renderForm(?array $formulation, array $items, string $title)
    {
        $db = db_connect();
        $chemicals = $db->table('chemicals')
            ->select('id, part_no, trade_name')
            ->orderBy('part_no', 'ASC')
            ->get()
            ->getResultArray();
        $groupNames = $db->table(self::TABLE)
            ->distinct()
            ->select('group_name')
            ->orderBy('group_name', 'ASC')
            ->get()
            ->getResultArray();
        $processNames = $db->table(self::TABLE)
            ->distinct()
            ->select('process_name')
            ->orderBy('process_name', 'ASC')
            ->get()
            ->getResultArray();
        $legacyMethods = $db->table(self::TABLE)
            ->distinct()
            ->select('application_method')
            ->where('application_method !=', '')
            ->orderBy('application_method', 'ASC')
            ->get()
            ->getResultArray();
        $segments = $db->table(self::TABLE)
            ->distinct()
            ->select('segment')
            ->where('segment !=', '')
            ->orderBy('segment', 'ASC')
            ->get()
            ->getResultArray();
        $tags = $db->table(self::TABLE)
            ->distinct()
            ->select('tag')
            ->where('tag !=', '')
            ->orderBy('tag', 'ASC')
            ->get()
            ->getResultArray();

        return $this->render('Modules\Warehouse\Views\finishing_formulation_form', [
            'title'       => $title,
            'formulation' => $formulation,
            'items'       => $items,
            'chemicals'   => $chemicals,
            'groupNames'  => array_column($groupNames, 'group_name'),
            'processNames'=> array_values(array_unique(array_merge(
                ['Coating', 'Coating Foam', 'Dipping', 'Dipping 1', 'Dipping 2', 'SG', 'SRT', 'RF', 'Spray'],
                array_column($processNames, 'process_name'),
                array_column($legacyMethods, 'application_method')
            ))),
            'segments'    => array_values(array_unique(array_merge(
                ['Automotive', 'Interior', 'Springbed', 'SR10'],
                array_column($segments, 'segment')
            ))),
            'tags'        => array_values(array_unique(array_merge(
                ['Produksi', 'Litbang', 'Sampling'],
                array_column($tags, 'tag')
            ))),
            'isEdit'      => $formulation !== null,
        ]);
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
        $version = filter_var($this->postString('version'), FILTER_VALIDATE_INT);
        if (
            $partNo === '' || mb_strlen($partNo) > 50
            || $groupName === '' || mb_strlen($groupName) > 100
            || $processName === '' || mb_strlen($processName) > 150
            || mb_strlen($segment) > 100
            || $tag === '' || mb_strlen($tag) > 100
            || $version === false || $version < 1 || $version > 2147483647
            || mb_strlen($note) > 5000
            || ! in_array($status, ['active', 'inactive'], true)
        ) {
            $this->validationError = 'Lengkapi Part No, Group Name, Process Name, Version, Tag, Status, dan pastikan panjang setiap field valid.';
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
                || preg_match('/^\d{1,12}(?:\.\d{1,6})?$/', $dosage) !== 1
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
            'part_no'            => $partNo,
            'group_name'         => $groupName,
            'process_name'       => $processName,
            'segment'            => $segment,
            'version'            => $version,
            'tag'                => $tag,
            'note'               => $note,
            'status'             => $status,
            'items'              => $items,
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

    private function replaceItems(int $formulationId, array $items): void
    {
        $db = db_connect();
        $db->table(self::ITEMS_TABLE)->where('formulation_id', $formulationId)->delete();
        foreach ($items as $item) {
            $item['formulation_id'] = $formulationId;
            $db->table(self::ITEMS_TABLE)->insert($item);
        }
    }

    private function formatDosageTotals(array $items): string
    {
        $totals = [];
        foreach ($items as $item) {
            $unit = (string) $item['dosage_unit'];
            $totals[$unit] = ($totals[$unit] ?? 0) + (float) $item['dosage'];
        }
        ksort($totals, SORT_NATURAL | SORT_FLAG_CASE);

        $summary = [];
        foreach ($totals as $unit => $total) {
            $amount = rtrim(rtrim(number_format($total, 6, '.', ''), '0'), '.');
            $summary[] = $amount . ' ' . $unit;
        }

        return implode(', ', $summary);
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
