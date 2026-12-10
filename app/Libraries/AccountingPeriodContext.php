<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;
use DomainException;
use InvalidArgumentException;
use Modules\Accounting\Models\AccountingPeriodModel;

class AccountingPeriodContext
{
    private const SESSION_KEY = 'accounting_period_selection';

    /** @var array{periods: list<array>, selected: array|null, mode: 'period'|'all'|'none'}|null */
    private ?array $context = null;

    /**
     * Current period filter for this request.
     *
     * The selected period is remembered per user. When a remembered open
     * period has since closed, the current open period is selected instead.
     * If there is no selection, the open period is used; otherwise mode is "none".
     *
     * @return array{periods: list<array>, selected: array|null, mode: 'period'|'all'|'none'}
     */
    public function get(): array
    {
        if ($this->context !== null) {
            return $this->context;
        }

        $periods = (new AccountingPeriodModel())
            ->orderBy('start_date', 'DESC')
            ->findAll();
        $byId = [];
        foreach ($periods as $period) {
            $byId[(int) $period['id']] = $period;
        }

        $session = session();
        $querySelection = service('request')->getGet('period_id');
        $selection = $session->get(self::SESSION_KEY);

        if ($querySelection !== null) {
            if ($querySelection === 'all') {
                $selection = 'all';
                $session->set(self::SESSION_KEY, $selection);
            } elseif (is_string($querySelection) && ctype_digit($querySelection) && isset($byId[(int) $querySelection])) {
                $selectedPeriod = $byId[(int) $querySelection];
                $selection = [
                    'id'     => (int) $selectedPeriod['id'],
                    'status' => $selectedPeriod['status'],
                ];
                $session->set(self::SESSION_KEY, $selection);
                return $this->context = [
                    'periods'  => $periods,
                    'selected' => $selectedPeriod,
                    'mode'     => 'period',
                ];
            } else {
                $session->remove(self::SESSION_KEY);
                $selection = null;
                $session->setFlashdata('warning', 'Periode yang dipilih tidak tersedia. Periode default digunakan.');
            }
        }

        if ($selection === 'all') {
            return $this->context = ['periods' => $periods, 'selected' => null, 'mode' => 'all'];
        }

        if (is_array($selection)
            && isset($selection['id'], $selection['status'])
            && isset($byId[(int) $selection['id']])) {
            $selectedPeriod = $byId[(int) $selection['id']];
            if ($selection['status'] !== 'open' || $selectedPeriod['status'] === 'open') {
                return $this->context = [
                    'periods'  => $periods,
                    'selected' => $selectedPeriod,
                    'mode'     => 'period',
                ];
            }
        }

        if (is_numeric($selection) && isset($byId[(int) $selection])) {
            $selectedPeriod = $byId[(int) $selection];
            if ($selectedPeriod['status'] === 'open') {
                $session->set(self::SESSION_KEY, [
                    'id'     => (int) $selectedPeriod['id'],
                    'status' => 'open',
                ]);
                return $this->context = [
                    'periods'  => $periods,
                    'selected' => $selectedPeriod,
                    'mode'     => 'period',
                ];
            }
        }

        $session->remove(self::SESSION_KEY);
        foreach ($periods as $period) {
            if ($period['status'] === 'open') {
                $session->set(self::SESSION_KEY, [
                    'id'     => (int) $period['id'],
                    'status' => 'open',
                ]);
                return $this->context = [
                    'periods'  => $periods,
                    'selected' => $period,
                    'mode'     => 'period',
                ];
            }
        }

        return $this->context = ['periods' => $periods, 'selected' => null, 'mode' => 'none'];
    }

    /**
     * Apply the current context to a query.
     *
     * "none" deliberately matches no records to avoid accidentally showing
     * unfiltered transactions when there is no active period.
     */
    public function applyTo(BaseBuilder $builder, string $column = 'period_id'): BaseBuilder
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $column)) {
            throw new InvalidArgumentException('Invalid accounting period column.');
        }

        $context = $this->get();
        if ($context['mode'] === 'all') {
            return $builder;
        }

        return $builder->where(
            $column,
            $context['mode'] === 'period' ? (int) $context['selected']['id'] : 0
        );
    }

    /**
     * Resolve the selected period for a write and enforce its open date range.
     *
     * @return array Selected accounting period row
     */
    public function requireWritablePeriod(string $transactionDate): array
    {
        $context = $this->get();
        $period = $context['selected'];

        if ($context['mode'] !== 'period' || $period === null) {
            throw new DomainException('Pilih periode akuntansi sebelum menyimpan transaksi.');
        }

        if ($period['status'] !== 'open') {
            throw new DomainException('Transaksi hanya dapat dicatat pada periode yang terbuka.');
        }

        if ($transactionDate < $period['start_date'] || $transactionDate > $period['end_date']) {
            throw new DomainException('Tanggal transaksi harus berada dalam periode akuntansi yang dipilih.');
        }

        return $period;
    }
}
