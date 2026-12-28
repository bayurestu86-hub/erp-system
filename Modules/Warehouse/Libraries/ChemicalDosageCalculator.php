<?php

namespace Modules\Warehouse\Libraries;

use InvalidArgumentException;

/**
 * Pure calculator for explicitly reviewed formulation dosage rules.
 *
 * It does not read or write stock, does not infer unit conversions, and does
 * not round the returned quantity. Callers must verify the chemical stock unit.
 */
class ChemicalDosageCalculator
{
    /**
     * @param array<string, mixed> $rule A row from chemical_dosage_unit_rules.
     * @param array<string, int|float|string|null> $basis Process-level calculation inputs.
     * @return array{status:string, quantity:float|null, unit:string|null, method:string, note:string}
     */
    public function calculate(array $rule, float $dosage, array $basis): array
    {
        $method = (string) ($rule['calculation_method'] ?? '');
        $unit = (string) ($rule['result_unit'] ?? '');

        if (($rule['status'] ?? '') !== 'active') {
            return $this->blocked($method, 'Aturan satuan belum disetujui dan diaktifkan.');
        }

        if (! is_finite($dosage) || $dosage <= 0) {
            throw new InvalidArgumentException('Dosis harus berupa angka positif yang valid.');
        }

        if ($unit === '') {
            return $this->blocked($method, 'Satuan hasil belum ditentukan.');
        }

        $quantity = match ($method) {
            'linear_dosage' => $dosage * $this->positiveBasis($basis, 'length_m'),
            'weight_dosage' => $dosage * $this->positiveBasis($basis, 'weight_kg'),
            'owf_percent' => ($dosage / 100) * $this->positiveBasis($basis, 'weight_kg'),
            'area_dosage' => $dosage
                * $this->positiveBasis($basis, 'length_m')
                * $this->positiveBasis($basis, 'fabric_width_m'),
            'bath_concentration' => $dosage * $this->positiveBasis($basis, 'bath_volume_l'),
            'blocked_ambiguous' => null,
            default => null,
        };

        if ($quantity === null) {
            return $this->blocked($method, 'Metode dosis belum didukung atau basisnya ambigu.');
        }

        if (! is_finite($quantity) || $quantity <= 0) {
            throw new InvalidArgumentException('Hasil kalkulasi tidak valid; periksa dosis dan basis produksi.');
        }

        return [
            'status' => 'ready',
            'quantity' => $quantity,
            'unit' => $unit,
            'method' => $method,
            'note' => 'Hasil belum dikonversi ke satuan stok. Pastikan satuan hasil sama dengan satuan persediaan bahan kimia.',
        ];
    }

    /**
     * @param array<string, int|float|string|null> $basis
     */
    private function positiveBasis(array $basis, string $key): float
    {
        $value = $basis[$key] ?? null;

        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Basis perhitungan wajib diisi: ' . $key . '.');
        }

        $number = (float) $value;
        if (! is_finite($number) || $number <= 0) {
            throw new InvalidArgumentException('Basis perhitungan harus lebih besar dari nol: ' . $key . '.');
        }

        return $number;
    }

    /**
     * @return array{status:string, quantity:null, unit:null, method:string, note:string}
     */
    private function blocked(string $method, string $note): array
    {
        return [
            'status' => 'needs_input',
            'quantity' => null,
            'unit' => null,
            'method' => $method,
            'note' => $note,
        ];
    }
}
