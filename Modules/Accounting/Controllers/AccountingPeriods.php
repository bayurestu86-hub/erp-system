<?php

namespace Modules\Accounting\Controllers;

use App\Controllers\BaseController;
use Modules\Accounting\Models\AccountingPeriodModel;

class AccountingPeriods extends BaseController
{
    private AccountingPeriodModel $periods;

    public function __construct()
    {
        $this->periods = new AccountingPeriodModel();
    }

    public function index()
    {
        return $this->render('Modules\Accounting\Views\periods', [
            'title' => 'Periode Akuntansi',
        ]);
    }

    public function datatable()
    {
        $draw = max(0, (int) $this->request->getPost('draw'));
        $start = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $search = trim((string) ($this->request->getPost('search')['value'] ?? ''));
        $order = $this->request->getPost('order');
        $orderColumn = (int) ($order[0]['column'] ?? 1);
        $orderDirection = strtolower((string) ($order[0]['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $orderColumns = [
            1 => 'name',
            2 => 'start_date',
            3 => 'end_date',
            4 => 'status',
        ];
        $orderBy = $orderColumns[$orderColumn] ?? 'start_date';
        $db = $this->periods->db;

        $totalRecords = $db->table('accounting_periods')->countAllResults();
        $builder = $db->table('accounting_periods');
        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('start_date', $search)
                ->orLike('end_date', $search)
                ->orLike('status', $search)
                ->groupEnd();
        }
        $filteredRecords = $builder->countAllResults(false);
        $builder
            ->select('id, name, start_date, end_date, status')
            ->orderBy($orderBy, $orderDirection);
        if ($length !== -1) {
            $builder->limit($length, $start);
        }
        $periods = $builder->get()
            ->getResultArray();

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $periods,
        ]);
    }

    public function store()
    {
        $data = $this->validatedPeriod();
        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($this->overlaps($data['start_date'], $data['end_date'])) {
            return redirect()->back()->withInput()->with('error', 'Rentang periode tidak boleh bertumpang tindih dengan periode lain.');
        }

        $latestWarehousePeriod = $this->periods->db->table('chemical_warehouse_periods')
            ->join('accounting_periods', 'accounting_periods.id = chemical_warehouse_periods.period_id')
            ->select('accounting_periods.start_date')
            ->orderBy('accounting_periods.start_date', 'DESC')
            ->get()
            ->getRowArray();
        if ($latestWarehousePeriod !== null && $data['start_date'] < $latestWarehousePeriod['start_date']) {
            return redirect()->back()->withInput()->with(
                'error',
                'Periode baru tidak dapat ditempatkan sebelum periode gudang yang sudah memiliki saldo.'
            );
        }

        $db = $this->periods->db;
        $db->transBegin();

        if (! $this->periods->insert($data) || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Periode akuntansi gagal disimpan.');
        }

        if ($data['status'] === 'open') {
            $periodId = (int) $this->periods->getInsertID();
            $db->table('accounting_periods')
                ->where('status', 'open')
                ->where('id !=', $periodId)
                ->update([
                    'status'     => 'closed',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Periode akuntansi gagal disimpan.');
        }

        $db->transCommit();

        return redirect()->to('/accounting/periods')->with('success', 'Periode akuntansi berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $period = $this->periods->find($id);
        if (! $period) {
            return redirect()->to('/accounting/periods')->with('error', 'Periode akuntansi tidak ditemukan.');
        }

        $data = $this->validatedPeriod($id);
        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($this->overlaps($data['start_date'], $data['end_date'], $id)) {
            return redirect()->back()->withInput()->with('error', 'Rentang periode tidak boleh bertumpang tindih dengan periode lain.');
        }

        $hasWarehouseBalances = $this->periods->db->table('chemical_warehouse_periods')
            ->countAllResults() > 0;
        if ($hasWarehouseBalances
            && ($data['start_date'] !== $period['start_date'] || $data['end_date'] !== $period['end_date'])) {
            return redirect()->back()->withInput()->with(
                'error',
                'Tanggal periode tidak dapat diubah setelah saldo gudang dicatat.'
            );
        }

        $db = $this->periods->db;
        $db->transBegin();

        if (! $this->periods->update($id, $data) || $db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Periode akuntansi gagal diperbarui.');
        }

        if ($data['status'] === 'open') {
            $db->table('accounting_periods')
                ->where('status', 'open')
                ->where('id !=', $id)
                ->update([
                    'status'     => 'closed',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Periode akuntansi gagal diperbarui.');
        }

        $db->transCommit();

        return redirect()->to('/accounting/periods')->with('success', 'Periode akuntansi berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (! $this->periods->find($id)) {
            return redirect()->to('/accounting/periods')->with('error', 'Periode akuntansi tidak ditemukan.');
        }

        if ($this->periods->db->table('chemical_warehouse_periods')
            ->where('period_id', $id)
            ->countAllResults() > 0) {
            return redirect()->to('/accounting/periods')->with(
                'error',
                'Periode yang sudah memiliki pencatatan saldo gudang tidak dapat dihapus.'
            );
        }

        if (! $this->periods->delete($id)) {
            return redirect()->to('/accounting/periods')->with('error', 'Periode akuntansi gagal dihapus.');
        }

        return redirect()->to('/accounting/periods')->with('success', 'Periode akuntansi berhasil dihapus.');
    }

    private function validatedPeriod(?int $id = null): ?array
    {
        $validationData = $this->request->getPost();
        $validationData['name'] = trim((string) ($validationData['name'] ?? ''));
        $uniqueNameRule = $id === null
            ? 'is_unique[accounting_periods.name]'
            : 'is_unique[accounting_periods.name,id,' . $id . ']';
        $rules = [
            'name'       => 'required|min_length[2]|max_length[100]|' . $uniqueNameRule,
            'start_date' => 'required|valid_date[Y-m-d]',
            'end_date'   => 'required|valid_date[Y-m-d]',
            'status'     => 'required|in_list[open,closed,locked]',
        ];

        if (! $this->validateData($validationData, $rules)) {
            return null;
        }

        $startDate = (string) $this->request->getPost('start_date');
        $endDate   = (string) $this->request->getPost('end_date');

        if ($startDate > $endDate) {
            $this->validator->setError('end_date', 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.');
            return null;
        }

        return [
            'name'       => $validationData['name'],
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'status'     => (string) $this->request->getPost('status'),
        ];
    }

    private function overlaps(string $startDate, string $endDate, ?int $exceptId = null): bool
    {
        $builder = $this->periods->builder()
            ->where('start_date <=', $endDate)
            ->where('end_date >=', $startDate);

        if ($exceptId !== null) {
            $builder->where('id !=', $exceptId);
        }

        return $builder->countAllResults() > 0;
    }
}
