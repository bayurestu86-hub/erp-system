<?php

namespace Modules\Warehouse\Libraries;

use InvalidArgumentException;

/**
 * Pure, unit-aware arithmetic for one process/chemical ledger row.
 * Never aggregate quantities from different units.
 */
class ProcessChemicalMassBalanceCalculator
{
    /**
     * @return array{issued:float,consumed:float,returned:float,approved_loss:float,pending_loss:float,unreconciled:float,unreserved_unreconciled:float,status:string}
     */
    public function calculate(
        $issued,
        $consumed,
        $returned,
        $approvedLoss,
        $pendingLoss = 0
    ): array {
        $issuedMilli = $this->toMilli($issued, 'issued');
        $consumedMilli = $this->toMilli($consumed, 'consumed');
        $returnedMilli = $this->toMilli($returned, 'returned');
        $approvedLossMilli = $this->toMilli($approvedLoss, 'approved loss');
        $pendingLossMilli = $this->toMilli($pendingLoss, 'pending loss');

        $unreconciledMilli = $issuedMilli - $consumedMilli - $returnedMilli - $approvedLossMilli;
        $unreservedMilli = $unreconciledMilli - $pendingLossMilli;

        $status = 'balanced';
        if ($unreconciledMilli < 0) {
            $status = 'over_reconciled';
        } elseif ($pendingLossMilli > $unreconciledMilli) {
            $status = 'invalid_pending_reservation';
        } elseif ($unreconciledMilli > 0) {
            $status = 'pending';
        }

        return [
            'issued' => (float) ($issuedMilli / 1000),
            'consumed' => (float) ($consumedMilli / 1000),
            'returned' => (float) ($returnedMilli / 1000),
            'approved_loss' => (float) ($approvedLossMilli / 1000),
            'pending_loss' => (float) ($pendingLossMilli / 1000),
            'unreconciled' => (float) ($unreconciledMilli / 1000),
            'unreserved_unreconciled' => (float) ($unreservedMilli / 1000),
            'status' => $status,
        ];
    }

    private function toMilli($value, string $label): int
    {
        if (! is_numeric($value) || ! is_finite((float) $value) || (float) $value < 0) {
            throw new InvalidArgumentException('Nilai ' . $label . ' harus berupa angka finite dan tidak negatif.');
        }

        $scaled = (float) $value * 1000;
        if (abs($scaled - round($scaled)) > 0.000001) {
            throw new InvalidArgumentException('Nilai ' . $label . ' maksimal memiliki tiga angka desimal.');
        }

        if ($scaled > PHP_INT_MAX || $scaled < 0) {
            throw new InvalidArgumentException('Nilai ' . $label . ' berada di luar rentang.');
        }

        return (int) round($scaled);
    }
}
