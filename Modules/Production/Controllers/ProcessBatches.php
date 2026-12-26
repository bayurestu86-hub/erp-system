<?php

namespace Modules\Production\Controllers;

use App\Controllers\BaseController;
use DomainException;
use Throwable;

class ProcessBatches extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $batches = $db->table('production_batches b')
            ->select('b.*, COUNT(DISTINCT p.id) AS process_count, COUNT(DISTINCT pl.production_batch_lot_id) AS lot_count')
            ->join('production_batch_processes p', 'p.batch_id = b.id', 'left')
            ->join('production_batch_process_lots pl', 'pl.production_batch_process_id = p.id', 'left')
            ->groupBy('b.id')
            ->orderBy('b.batch_date', 'DESC')
            ->orderBy('b.id', 'DESC')
            ->get()->getResultArray();

        $lots = $db->table('production_order_lots l')
            ->select('l.*, o.order_no, o.customer_name')
            ->join('production_orders o', 'o.id = l.production_order_id')
            ->where('l.status', 'open')
            ->orderBy('o.order_no', 'ASC')
            ->orderBy('l.lot_code', 'ASC')
            ->get()->getResultArray();

        $formulations = $db->table('finishing_formulation_details d')
            ->select('d.id, d.part_no, d.version, d.status, h.group_name, h.process_name, h.segment')
            ->join('finishing_formulation_headers h', 'h.id = d.header_id')
            ->where('d.status', 'active')
            ->orderBy('h.process_name', 'ASC')
            ->orderBy('d.part_no', 'ASC')
            ->orderBy('d.version', 'DESC')
            ->get()->getResultArray();

        return $this->render('Modules\Production\Views\process_batches', [
            'title'        => 'Process Batch',
            'batches'      => $batches,
            'lots'         => $lots,
            'formulations' => $formulations,
        ]);
    }

    public function store()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/production/process-batches');
        }

        $batchCode = strtoupper(trim((string) $this->request->getPost('batch_code')));
        $batchDate = trim((string) $this->request->getPost('batch_date'));
        $notes = trim((string) $this->request->getPost('notes'));
        $processes = $this->request->getPost('processes');
        $errors = [];

        if ($batchCode === '' || strlen($batchCode) > 40) {
            $errors[] = 'Batch Code wajib diisi (maksimal 40 karakter).';
        }
        $date = \DateTime::createFromFormat('!Y-m-d', $batchDate);
        if ($date === false || $date->format('Y-m-d') !== $batchDate) {
            $errors[] = 'Tanggal batch tidak valid.';
        }
        if (! is_array($processes) || $processes === []) {
            $errors[] = 'Tambahkan minimal satu detail proses.';
        }

        $normalized = [];
        $allLotIds = [];
        $processCodes = [];
        if (is_array($processes)) {
            foreach ($processes as $index => $process) {
                if (! is_array($process)) {
                    $errors[] = 'Detail proses tidak valid.';
                    continue;
                }
                $code = strtoupper(trim((string) ($process['process_code'] ?? '')));
                $formulationId = (int) ($process['formulation_detail_id'] ?? 0);
                $lotIds = $process['lot_ids'] ?? [];
                if ($code === '' || strlen($code) > 40) {
                    $errors[] = 'Process Code pada detail ' . ($index + 1) . ' wajib diisi.';
                }
                if ($formulationId <= 0) {
                    $errors[] = 'Pilih versi formulasi pada detail ' . ($index + 1) . '.';
                }
                if (! is_array($lotIds) || $lotIds === []) {
                    $errors[] = 'Pilih minimal satu Fabric Lot pada detail ' . ($index + 1) . '.';
                    $lotIds = [];
                }
                $lotIds = array_values(array_unique(array_filter(array_map('intval', $lotIds), static fn ($id) => $id > 0)));
                $normalized[] = [
                    'process_code' => $code,
                    'formulation_detail_id' => $formulationId,
                    'lot_ids' => $lotIds,
                ];
                $allLotIds = array_merge($allLotIds, $lotIds);
                $processCodes[] = $code;
            }
        }

        if (count($processCodes) !== count(array_unique($processCodes))) {
            $errors[] = 'Process Code tidak boleh duplikat dalam satu batch.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('error', implode(' ', $errors));
        }

        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $userId = (int) session()->get('user_id');

        try {
            $db->transBegin();

            if ($db->table('production_batches')->where('batch_code', $batchCode)->countAllResults() > 0) {
                throw new DomainException('Batch Code sudah digunakan.');
            }

            $lotIds = array_values(array_unique($allLotIds));
            if ($lotIds === []) {
                throw new DomainException('Tidak ada Fabric Lot yang dipilih.');
            }
            $placeholders = implode(',', array_fill(0, count($lotIds), '?'));
            $sourceLots = $db->query(
                'SELECT l.*, o.order_no
                 FROM production_order_lots l
                 INNER JOIN production_orders o ON o.id = l.production_order_id
                 WHERE l.id IN (' . $placeholders . ') AND l.status = ?
                 FOR UPDATE',
                array_merge($lotIds, ['open'])
            )->getResultArray();

            if (count($sourceLots) !== count($lotIds)) {
                throw new DomainException('Satu atau lebih Fabric Lot tidak tersedia atau sudah tidak berstatus Open. Muat ulang halaman.');
            }
            $sourceById = [];
            foreach ($sourceLots as $lot) {
                $sourceById[(int) $lot['id']] = $lot;
            }

            $formulationIds = array_values(array_unique(array_column($normalized, 'formulation_detail_id')));
            $formulationPlaceholders = implode(',', array_fill(0, count($formulationIds), '?'));
            $formulationRows = $db->query(
                'SELECT d.id, d.status, h.process_name
                 FROM finishing_formulation_details d
                 INNER JOIN finishing_formulation_headers h ON h.id = d.header_id
                 WHERE d.id IN (' . $formulationPlaceholders . ')',
                $formulationIds
            )->getResultArray();
            $formulationById = [];
            foreach ($formulationRows as $row) {
                $formulationById[(int) $row['id']] = $row;
            }
            if (count($formulationById) !== count($formulationIds)) {
                throw new DomainException('Versi formulasi yang dipilih tidak ditemukan.');
            }

            foreach ($normalized as $process) {
                $formula = $formulationById[$process['formulation_detail_id']];
                if ($formula['status'] !== 'active') {
                    throw new DomainException('Hanya versi formulasi berstatus Active yang dapat dipakai untuk batch baru.');
                }
                foreach ($process['lot_ids'] as $lotId) {
                    if (! isset($sourceById[$lotId])) {
                        throw new DomainException('Fabric Lot yang dipilih tidak valid.');
                    }
                }
            }

            $db->table('production_batches')->insert([
                'batch_code' => $batchCode,
                'batch_date' => $batchDate,
                'status'     => 'draft',
                'notes'      => $notes !== '' ? $notes : null,
                'created_by' => $userId > 0 ? $userId : null,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $batchId = (int) $db->insertID();

            $batchLotIds = [];
            foreach ($sourceById as $sourceId => $source) {
                $db->table('production_batch_lots')->insert([
                    'batch_id'           => $batchId,
                    'source_lot_id'      => $sourceId,
                    'lot_code'           => $source['lot_code'],
                    'fabric_code'        => $source['fabric_code'],
                    'fabric_description' => $source['fabric_description'],
                    'planned_length_m'   => $source['planned_length_m'],
                    'planned_weight_kg'  => $source['planned_weight_kg'],
                    'notes'              => 'Source: ' . $source['order_no'],
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
                $batchLotIds[$sourceId] = (int) $db->insertID();
            }

            foreach ($normalized as $process) {
                $formula = $formulationById[$process['formulation_detail_id']];
                $db->table('production_batch_processes')->insert([
                    'batch_id'              => $batchId,
                    'process_code'          => $process['process_code'],
                    'process_type'          => $formula['process_name'],
                    'formulation_detail_id' => $process['formulation_detail_id'],
                    'status'                => 'planned',
                    'created_by'            => $userId > 0 ? $userId : null,
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);
                $processId = (int) $db->insertID();

                foreach ($process['lot_ids'] as $sourceId) {
                    $source = $sourceById[$sourceId];
                    $db->table('production_batch_process_lots')->insert([
                        'production_batch_process_id' => $processId,
                        'production_batch_lot_id'     => $batchLotIds[$sourceId],
                        'batch_id'                    => $batchId,
                        'planned_length_m'            => $source['planned_length_m'],
                        'planned_weight_kg'           => $source['planned_weight_kg'],
                        'status'                      => 'planned',
                        'created_at'                  => $now,
                        'updated_at'                  => $now,
                    ]);
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan Process Batch.');
            }
            $db->transCommit();

            return redirect()->to('/production/process-batches')->with(
                'success',
                'Process Batch berhasil dibuat. Setiap proses menyimpan versi formulasi dan relasi lot sumber.'
            );
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', '[ProcessBatches::store] ' . $exception->getMessage());
            return redirect()->back()->withInput()->with('error', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Gagal menyimpan Process Batch. Periksa data dan coba kembali.');
        }
    }
}
