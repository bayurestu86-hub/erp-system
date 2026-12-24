<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use Modules\Warehouse\Libraries\ChemicalDosageCalculator;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Read-only theoretical chemical requirement preview for one exact process.
 * This endpoint never reserves, issues, consumes, or changes stock.
 */
class ProcessChemicalRequirements extends BaseController
{
    public function show(int $processId)
    {
        $basisMode = strtolower(trim((string) $this->request->getGet('basis')));
        if (! in_array($basisMode, ['planned', 'actual'], true)) {
            $basisMode = 'planned';
        }

        $data = $this->buildPreviewData($processId, $basisMode);
        if ($data === null) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)
                ->setBody('Process tidak ditemukan.');
        }

        $data['title'] = 'Requirement Preview per Process';
        $data['basisMode'] = $basisMode;
        $data['history'] = db_connect()->table('process_chemical_requirement_runs')
            ->select('id, run_code, basis_mode, calculation_status, line_count, calculated_line_count, blocked_line_count, created_by, created_at')
            ->where('production_batch_process_id', $processId)
            ->orderBy('id', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        return $this->render('Modules\\Warehouse\\Views\\process_chemical_requirements', $data);
    }

    /**
     * Persist an immutable snapshot of the current preview.
     * This action never posts inventory or changes allocation balances.
     */
    public function storeSnapshot(int $processId)
    {
        $basisMode = strtolower(trim((string) $this->request->getPost('basis_mode')));
        if (! in_array($basisMode, ['planned', 'actual'], true)) {
            return redirect()->back()->with('error', 'Basis snapshot tidak valid.');
        }

        $db = db_connect();
        try {
            $db->transBegin();
            $lockedProcess = $db->query(
                'SELECT id FROM production_batch_processes WHERE id = ? FOR UPDATE',
                [$processId]
            )->getRowArray();
            if ($lockedProcess === null) {
                throw new \DomainException('Process tidak ditemukan.');
            }

            $data = $this->buildPreviewData($processId, $basisMode);
            if ($data === null) {
                throw new \DomainException('Process tidak ditemukan.');
            }

            $requirements = $data['requirements'];
            $calculated = count(array_filter($requirements, static fn (array $line): bool => $line['status'] === 'calculated_unverified'));
            $blocked = count($requirements) - $calculated;
            $summaryStatus = $requirements === [] ? 'blocked' : ($blocked === 0 ? 'calculated_unverified' : ($calculated > 0 ? 'partially_blocked' : 'blocked'));
            $createdAt = date('Y-m-d H:i:s');
            $runCode = 'CRQ-' . date('Ymd-His') . '-P' . $processId . '-' . strtoupper(bin2hex(random_bytes(3)));

            $processSnapshot = [
                'process' => $data['process'],
                'basis_mode' => $basisMode,
                'captured_at' => $createdAt,
                'application_timezone' => date_default_timezone_get(),
            ];
            $basisSnapshot = [
                'lots' => $data['lotBasis'],
                'aggregate_basis' => $data['aggregateBasisSummary'],
            ];

            $db->table('process_chemical_requirement_runs')->insert([
                'run_code' => $runCode,
                'production_batch_process_id' => $processId,
                'formulation_detail_id' => (int) $data['process']['formulation_detail_id'],
                'basis_mode' => $basisMode,
                'calculation_status' => $summaryStatus,
                'line_count' => count($requirements),
                'calculated_line_count' => $calculated,
                'blocked_line_count' => $blocked,
                'basis_snapshot_json' => json_encode($basisSnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'process_snapshot_json' => json_encode($processSnapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'created_by' => session()->get('user_id') ?: null,
                'created_at' => $createdAt,
            ]);
            $runId = (int) $db->insertID();

            foreach ($requirements as $line) {
                $db->table('process_chemical_requirement_run_lines')->insert([
                    'run_id' => $runId,
                    'formulation_item_id' => $line['formulation_item_id'] ?: null,
                    'chemical_id' => $line['chemical_id'],
                    'dosage' => is_numeric($line['dosage']) ? $line['dosage'] : null,
                    'dosage_unit' => $line['dosage_unit'],
                    'calculation_method' => $line['method'],
                    'result_quantity' => $line['quantity'],
                    'result_unit' => $line['result_unit'],
                    'line_status' => $line['status'],
                    'validation_note' => $line['note'],
                    'line_snapshot_json' => json_encode($line['snapshot'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'created_at' => $createdAt,
                ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan requirement snapshot.');
            }
            $db->transCommit();

            return redirect()->to(site_url('warehouse/process-chemical-requirements/' . $processId) . '?basis=' . $basisMode)
                ->with('success', 'Requirement snapshot ' . $runCode . ' berhasil disimpan. Snapshot bersifat immutable dan tidak mengubah stok.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', '[ProcessChemicalRequirements::storeSnapshot] ' . $exception->getMessage());
            return redirect()->back()->with('error', $exception instanceof \DomainException
                ? $exception->getMessage()
                : 'Snapshot gagal disimpan. Tidak ada perubahan stok.');
        }
    }

    public function run(int $processId, int $runId)
    {
        $db = db_connect();
        $run = $db->table('process_chemical_requirement_runs r')
            ->select('r.*, p.process_code, b.batch_code, d.part_no, d.version, h.group_name')
            ->join('production_batch_processes p', 'p.id = r.production_batch_process_id')
            ->join('production_batches b', 'b.id = p.batch_id')
            ->join('finishing_formulation_details d', 'd.id = r.formulation_detail_id')
            ->join('finishing_formulation_headers h', 'h.id = d.header_id')
            ->where('r.id', $runId)
            ->where('r.production_batch_process_id', $processId)
            ->get()->getRowArray();

        if ($run === null) {
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)
                ->setBody('Requirement snapshot tidak ditemukan.');
        }

        $lines = $db->table('process_chemical_requirement_run_lines')
            ->where('run_id', $runId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
        foreach ($lines as &$line) {
            $line['snapshot'] = json_decode((string) $line['line_snapshot_json'], true) ?: [];
        }
        unset($line);

        $basis = json_decode((string) $run['basis_snapshot_json'], true) ?: [];
        return $this->render('Modules\\Warehouse\\Views\\process_chemical_requirement_run', [
            'title' => 'Requirement Snapshot ' . $run['run_code'],
            'run' => $run,
            'lines' => $lines,
            'basis' => $basis,
        ]);
    }

    private function buildPreviewData(int $processId, string $basisMode): ?array
    {
        $db = db_connect();
        $process = $db->table('production_batch_processes p')
            ->select('p.id AS process_id, p.process_code, p.process_type, p.status AS process_status, '
                . 'p.formulation_detail_id, b.batch_code, b.batch_date, b.status AS batch_status, '
                . 'd.part_no, d.version, d.status AS formulation_status, h.group_name')
            ->join('production_batches b', 'b.id = p.batch_id')
            ->join('finishing_formulation_details d', 'd.id = p.formulation_detail_id')
            ->join('finishing_formulation_headers h', 'h.id = d.header_id')
            ->where('p.id', $processId)
            ->get()->getRowArray();

        if ($process === null) {
            return null;
        }

        $lots = $db->table('production_batch_process_lots pl')
            ->select('pl.id AS process_lot_id, pl.production_batch_lot_id, pl.planned_length_m, '
                . 'pl.planned_weight_kg, pl.actual_length_m, pl.actual_weight_kg, '
                . 'bl.lot_code, bl.fabric_code')
            ->join('production_batch_lots bl', 'bl.id = pl.production_batch_lot_id')
            ->where('pl.production_batch_process_id', $processId)
            ->orderBy('pl.id', 'ASC')
            ->get()->getResultArray();

        $items = $db->table('finishing_formulation_items i')
            ->select('i.id AS formulation_item_id, i.chemical_id, i.dosage, i.dosage_unit, i.sequence, '
                . 'c.part_no, c.trade_name')
            ->join('chemicals c', 'c.id = i.chemical_id', 'left')
            ->where('i.detail_version_id', (int) $process['formulation_detail_id'])
            ->orderBy('i.sequence', 'ASC')
            ->orderBy('i.id', 'ASC')
            ->get()->getResultArray();

        $rules = $db->table('chemical_dosage_unit_rules')->get()->getResultArray();
        $rulesByUnit = [];
        foreach ($rules as $rule) {
            $rulesByUnit[$this->normalizeUnit((string) $rule['unit_key'])] = $rule;
        }

        $lotBasis = $this->buildLotBasis($lots, $basisMode);
        $calculator = new ChemicalDosageCalculator();
        $requirements = [];
        $aggregateSummary = [];
        foreach ($items as $item) {
            $unitKey = $this->normalizeUnit((string) ($item['dosage_unit'] ?? ''));
            $rule = $rulesByUnit[$unitKey] ?? null;
            $status = 'needs_input';
            $quantity = null;
            $resultUnit = null;
            $method = (string) ($rule['calculation_method'] ?? 'unregistered_unit');
            $note = 'Satuan dosis belum terdaftar pada registry; tidak dihitung otomatis.';
            $basis = ['status' => 'blocked', 'values' => [], 'note' => 'Aturan dosis belum tersedia.'];

            if ($item['chemical_id'] === null || $item['part_no'] === null) {
                $note = 'Referensi bahan kimia pada detail formulasi tidak ditemukan.';
            } elseif ($rule !== null) {
                $basis = $this->aggregateBasis($lotBasis, $method);
                if ($basis['status'] !== 'ready') {
                    $note = $basis['note'];
                } else {
                    try {
                        $result = $calculator->calculate($rule, (float) $item['dosage'], $basis['values']);
                        $status = $result['status'] === 'ready' ? 'calculated_unverified' : $result['status'];
                        $quantity = $result['quantity'];
                        $resultUnit = $result['unit'];
                        $note = $result['status'] === 'ready'
                            ? 'Hasil teoritis berhasil dihitung, tetapi belum diverifikasi terhadap satuan stok chemical pada gudang/periode. Jangan gunakan untuk issue sebelum pemeriksaan satuan.'
                            : $result['note'];
                    } catch (\InvalidArgumentException $exception) {
                        $note = $exception->getMessage();
                    } catch (Throwable $exception) {
                        log_message('error', '[ProcessChemicalRequirements] ' . $exception->getMessage());
                        $note = 'Perhitungan gagal divalidasi; hasil tidak dapat digunakan.';
                    }
                }
            }

            $snapshot = [
                'formulation_item_id' => (int) $item['formulation_item_id'],
                'chemical_id' => $item['chemical_id'] !== null ? (int) $item['chemical_id'] : null,
                'chemical_part_no' => (string) ($item['part_no'] ?? '-'),
                'chemical_name' => (string) ($item['trade_name'] ?? 'Chemical tidak ditemukan'),
                'sequence' => (int) $item['sequence'],
                'dosage' => $item['dosage'],
                'dosage_unit' => (string) ($item['dosage_unit'] ?? ''),
                'rule_snapshot' => $rule,
                'basis_snapshot' => $basis,
            ];
            $requirements[] = [
                'formulation_item_id' => (int) $item['formulation_item_id'],
                'chemical_id' => $item['chemical_id'] !== null ? (int) $item['chemical_id'] : null,
                'part_no' => (string) ($item['part_no'] ?? '-'),
                'trade_name' => (string) ($item['trade_name'] ?? 'Chemical tidak ditemukan'),
                'dosage' => $item['dosage'],
                'dosage_unit' => (string) ($item['dosage_unit'] ?? ''),
                'method' => $method,
                'status' => $status,
                'quantity' => $quantity,
                'result_unit' => $resultUnit,
                'note' => $note,
                'snapshot' => $snapshot,
            ];
            $aggregateSummary[(string) $item['formulation_item_id']] = $basis;
        }

        return [
            'process' => $process,
            'lots' => $lots,
            'lotBasis' => $lotBasis,
            'requirements' => $requirements,
            'aggregateBasisSummary' => $aggregateSummary,
        ];
    }

    private function buildLotBasis(array $lots, string $mode): array
    {
        $rows = [];
        foreach ($lots as $lot) {
            $lengthKey = $mode === 'actual' ? 'actual_length_m' : 'planned_length_m';
            $weightKey = $mode === 'actual' ? 'actual_weight_kg' : 'planned_weight_kg';
            $length = $lot[$lengthKey] ?? null;
            $weight = $lot[$weightKey] ?? null;
            $rows[] = [
                'lot_code' => (string) $lot['lot_code'],
                'fabric_code' => (string) $lot['fabric_code'],
                'length_m' => $this->validPositive($length) ? (float) $length : null,
                'weight_kg' => $this->validPositive($weight) ? (float) $weight : null,
            ];
        }
        return $rows;
    }

    private function aggregateBasis(array $lots, string $method): array
    {
        if ($lots === []) {
            return ['status' => 'blocked', 'values' => [], 'note' => 'Process belum memiliki Fabric Lot.'];
        }

        $key = match ($method) {
            'linear_dosage' => 'length_m',
            'weight_dosage', 'owf_percent' => 'weight_kg',
            'area_dosage' => 'length_m',
            'bath_concentration' => null,
            default => null,
        };

        if ($method === 'bath_concentration') {
            return ['status' => 'blocked', 'values' => [], 'note' => 'Volume bath belum dicatat pada data proses; g/L atau ml/L belum dapat dihitung.'];
        }
        if ($method === 'area_dosage') {
            return ['status' => 'blocked', 'values' => [], 'note' => 'Lebar kain belum tersedia sebagai basis terverifikasi; g/m² belum dapat dihitung.'];
        }
        if ($key === null) {
            return ['status' => 'blocked', 'values' => [], 'note' => 'Metode atau basis dosis belum didukung.'];
        }

        $total = 0.0;
        foreach ($lots as $lot) {
            if ($lot[$key] === null) {
                return ['status' => 'blocked', 'values' => [], 'note' => 'Basis ' . $key . ' belum lengkap untuk seluruh Fabric Lot; tidak dilakukan fallback ke nilai planned/actual lain.'];
            }
            $total += (float) $lot[$key];
        }

        if (! is_finite($total) || $total <= 0) {
            return ['status' => 'blocked', 'values' => [], 'note' => 'Total basis proses harus lebih besar dari nol.'];
        }

        $values = match ($method) {
            'linear_dosage' => ['length_m' => $total],
            default => ['weight_kg' => $total],
        };
        return ['status' => 'ready', 'values' => $values, 'note' => ''];
    }

    private function normalizeUnit(string $unit): string
    {
        $unit = mb_strtolower(trim($unit));
        $unit = str_replace(['²', ' '], ['2', ''], $unit);
        return $unit;
    }

    private function validPositive($value): bool
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value > 0;
    }
}
