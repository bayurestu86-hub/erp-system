<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AccountingPeriodContext;

class Home extends BaseController
{
    private const INCOMING = ['in', 'external_in', 'transfer_in', 'adjust_in', 'big_warehouse_in'];
    private const OUTGOING = ['out', 'external_out', 'transfer_out', 'adjust_out', 'big_warehouse_return'];

    /** Jenis transaksi yang tidak ditampilkan di "Transaksi terakhir" (saldo awal bisa ratusan baris). */
    private const HIDDEN_IN_RECENT = ['opening', 'opening_allocate'];

    public function index()
    {
        $data = [
            'title'   => 'Gudang',
            'isAdmin' => session('role') === 'admin',
        ];

        // Seluruh halaman Gudang (selain Ringkasan) hanya untuk admin, jadi data hanya dimuat untuk admin.
        if ($data['isAdmin']) {
            $data += $this->dashboard();
        }

        return $this->render('Modules\Warehouse\Views\index', $data);
    }

    private function dashboard(): array
    {
        $db      = db_connect();
        $context = (new AccountingPeriodContext())->get();
        $period  = ($context['mode'] === 'period' && $context['selected'] !== null) ? $context['selected'] : null;
        $periodId = $period !== null ? (int) $period['id'] : null;

        $warehouseTotals = $db->table('chemical_warehouses')
            ->select("COUNT(*) AS total, COALESCE(SUM(status = 'active'), 0) AS active", false)
            ->get()->getRowArray();

        $movements = $db->table('chemical_stock_movements');
        if ($periodId !== null) {
            $movements->where('period_id', $periodId);
        }
        $incoming = (clone $movements)->whereIn('movement_type', self::INCOMING)->countAllResults();
        $outgoing = (clone $movements)->whereIn('movement_type', self::OUTGOING)->countAllResults();

        // Definisi "transaksi" sama dengan KPI: hanya yang masuk/keluar (tanpa saldo awal & alokasi).
        $countedTypes = "'" . implode("','", array_merge(self::INCOMING, self::OUTGOING)) . "'";
        $warehouseSql = 'SELECT w.id, w.code, w.name, w.status, '
            . '(SELECT COUNT(*) FROM chemical_stock_movements m WHERE m.warehouse_id = w.id'
            . ' AND m.movement_type IN (' . $countedTypes . ')'
            . ($periodId !== null ? ' AND m.period_id = ?' : '') . ') AS movement_count '
            . "FROM chemical_warehouses w ORDER BY (w.status = 'active') DESC, w.name ASC";

        $recent = $db->table('chemical_stock_movements m')
            ->select('m.id, m.movement_type, m.quantity, m.unit, m.reference, m.created_at, '
                . 'c.trade_name, w.id AS warehouse_id, w.code AS warehouse_code, w.name AS warehouse_name')
            ->join('chemicals c', 'c.id = m.chemical_id')
            ->join('chemical_warehouses w', 'w.id = m.warehouse_id')
            ->whereNotIn('m.movement_type', self::HIDDEN_IN_RECENT);
        if ($periodId !== null) {
            $recent->where('m.period_id', $periodId);
        }

        return [
            'period'          => $period,
            'warehouseTotals' => [
                'total'  => (int) ($warehouseTotals['total'] ?? 0),
                'active' => (int) ($warehouseTotals['active'] ?? 0),
            ],
            'chemicalCount'   => $db->table('chemicals')->countAllResults(),
            'movementTotals'  => ['incoming' => $incoming, 'outgoing' => $outgoing],
            'warehouseRows'   => $db->query($warehouseSql, $periodId !== null ? [$periodId] : [])->getResultArray(),
            'recentMovements' => $recent->orderBy('m.created_at', 'DESC')->orderBy('m.id', 'DESC')->limit(8)->get()->getResultArray(),
            'movementLabels'  => [
                'in'                   => ['success', 'Masuk'],
                'out'                  => ['warning', 'Keluar'],
                'external_in'          => ['success', 'Penerimaan eksternal'],
                'external_out'         => ['warning', 'Pengeluaran eksternal'],
                'big_warehouse_in'     => ['success', 'Masuk dari gudang besar'],
                'big_warehouse_return' => ['warning', 'Kembali ke gudang besar'],
                'transfer_in'          => ['success', 'Transfer masuk'],
                'transfer_out'         => ['warning', 'Transfer keluar'],
                'allocate'             => ['info', 'Alokasi'],
                'release'              => ['secondary', 'Pengembalian allocated'],
                'adjust_in'            => ['success', 'Adjustment bertambah'],
                'adjust_out'           => ['warning', 'Adjustment berkurang'],
            ],
        ];
    }
}
