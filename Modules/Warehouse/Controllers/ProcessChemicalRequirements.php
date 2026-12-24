<?php

namespace Modules\\Warehouse\\Controllers;

use App\\Controllers\\BaseController;
use Modules\\Warehouse\\Libraries\\ChemicalDosageCalculator;
use CodeIgniter\\HTTP\\ResponseInterface;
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
            return $this->response->setStatusCode(ResponseInterface::HTTP_NOT_FOUND)
                ->setBody('Process tidak ditemukan.');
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
        foreach ($items as $item) {
            $unitKey = $this->normalizeUnit((string) ($item['dosage_unit'] ?? ''));
            $rule = $rulesByUnit[$unitKey] ?? null;
            $status = 'needs_input';
            $quantity = null;
            $resultUnit = null;
            $method = (string) ($rule['calculation_method'] ?? 'unregistered_unit');
            $note = 'Satuan dosis belum terdaftar pada registry; tidak dihitung otomatis.';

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
                    } catch (\\InvalidArgumentException $exception) {
                        $note = $exception->getMessage();
                    } catch (Throwable $exception) {
                        log_message('error', '[ProcessChemicalRequirements] ' . $exception->getMessage());
                        $note = 'Perhitungan gagal divalidasi; hasil tidak dapat digunakan.';
                    }
                }
            }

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
            ];
        }

        return $this->render('Modules\\Warehouse\\Views\\process_chemical_requirements', [
            'title' => 'Requirement Preview per Process',
            'process' => $process,
            'lots' => $lots,
            'lotBasis' => $lotBasis,
            'requirements' => $requirements,
            'basisMode' => $basisMode,
        ]);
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
