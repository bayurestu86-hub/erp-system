<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AccountingPeriodContext;
use DomainException;
use Throwable;

class ProcessChemicalConsumption extends BaseController
{
    private AccountingPeriodContext $periodContext;

    public function __construct()
    {
        $this->periodContext = new AccountingPeriodContext();
    }

    public function index()
    {
        $context = $this->periodContext->get();
        $period = $context['mode'] === 'period' ? $context['selected'] : null;
        $issues = [];
        if ($period !== null) {
            $issues = db_connect()->query(
                'SELECT i.id AS issue_id, i.production_batch_process_id, i.issued_quantity, i.unit, i.issued_at,
                        i.note, i.period_id, i.chemical_id, i.warehouse_id,
                        c.part_no, c.trade_name, w.code AS warehouse_code, w.name AS warehouse_name,
                        p.process_code, b.batch_code,
                        COALESCE(u.consumed_quantity, 0) AS consumed_quantity,
                        COALESCE(rt.returned_quantity, 0) AS returned_quantity,
                        COALESCE(ls.approved_loss, 0) AS approved_loss,
                        COALESCE(ls.pending_loss, 0) AS pending_loss,
                        (i.issued_quantity - COALESCE(u.consumed_quantity, 0) - COALESCE(rt.returned_quantity, 0)
                         - COALESCE(ls.approved_loss, 0) - COALESCE(ls.pending_loss, 0)) AS remaining_quantity
                 FROM process_chemical_issues i
                 INNER JOIN production_batch_processes p ON p.id = i.production_batch_process_id
                 INNER JOIN production_batches b ON b.id = p.batch_id
                 INNER JOIN chemicals c ON c.id = i.chemical_id
                 INNER JOIN chemical_warehouses w ON w.id = i.warehouse_id
                 LEFT JOIN (
                    SELECT issue_id, SUM(consumed_quantity) AS consumed_quantity
                    FROM process_chemical_consumptions
                    GROUP BY issue_id
                 ) u ON u.issue_id = i.id
                 LEFT JOIN (
                    SELECT issue_id, SUM(returned_quantity) AS returned_quantity
                    FROM process_chemical_returns GROUP BY issue_id
                 ) rt ON rt.issue_id = i.id
                 LEFT JOIN (
                    SELECT q.issue_id,
                           SUM(CASE WHEN d.decision='approved' THEN q.requested_quantity ELSE 0 END) AS approved_loss,
                           SUM(CASE WHEN d.id IS NULL THEN q.requested_quantity ELSE 0 END) AS pending_loss
                    FROM process_chemical_loss_requests q
                    LEFT JOIN process_chemical_loss_decisions d ON d.loss_request_id = q.id
                    GROUP BY q.issue_id
                 ) ls ON ls.issue_id = i.id
                 WHERE i.period_id = ?
                 ORDER BY i.issued_at DESC, i.id DESC',
                [(int) $period['id']]
            )->getResultArray();
        }

        return $this->render('Modules\Warehouse\Views\process_chemical_consumption', [
            'title' => 'Actual Chemical Consumption',
            'periodContext' => $context,
            'period' => $period,
            'issues' => $issues,
        ]);
    }

    public function store()
    {
        $issueId = filter_var($this->request->getPost('issue_id'), FILTER_VALIDATE_INT);
        $quantity = $this->normalizeQuantity((string) $this->request->getPost('quantity'));
        $note = trim((string) $this->request->getPost('note'));
        if ($issueId === false || $issueId < 1 || $quantity === null) {
            return redirect()->back()->withInput()->with('error', 'Data pemakaian aktual tidak valid.');
        }

        $db = db_connect();
        try {
            $period = $this->periodContext->requireWritablePeriod(date('Y-m-d'));
            $db->transBegin();

            $periodRow = $db->query(
                'SELECT id, status FROM accounting_periods WHERE id = ? FOR UPDATE',
                [(int) $period['id']]
            )->getRowArray();
            if ($periodRow === null || $periodRow['status'] !== 'open') {
                throw new DomainException('Periode akuntansi tidak terbuka.');
            }

            $identity = $db->table('process_chemical_issues')
                ->select('production_batch_process_id, period_id')
                ->where('id', $issueId)
                ->where('period_id', (int) $period['id'])
                ->get()->getRowArray();
            if ($identity === null) {
                throw new DomainException('Issue tidak ditemukan pada periode aktif.');
            }

            $process = $db->query(
                'SELECT id, status FROM production_batch_processes WHERE id = ? FOR UPDATE',
                [(int) $identity['production_batch_process_id']]
            )->getRowArray();
            if ($process === null || $process['status'] !== 'in_progress') {
                throw new DomainException('Pemakaian aktual hanya dapat dicatat pada proses berstatus in_progress.');
            }

            $issue = $db->query(
                'SELECT id, production_batch_process_id, issued_quantity, unit, period_id
                 FROM process_chemical_issues WHERE id = ? FOR UPDATE',
                [$issueId]
            )->getRowArray();
            if ($issue === null || (int) $issue['production_batch_process_id'] !== (int) $process['id']) {
                throw new DomainException('Identitas issue tidak valid.');
            }

            $totals = $db->query(
                "SELECT
                    (SELECT COALESCE(SUM(consumed_quantity),0) FROM process_chemical_consumptions WHERE issue_id=?) AS consumed,
                    (SELECT COALESCE(SUM(returned_quantity),0) FROM process_chemical_returns WHERE issue_id=?) AS returned,
                    (SELECT COALESCE(SUM(q.requested_quantity),0) FROM process_chemical_loss_requests q
                     JOIN process_chemical_loss_decisions d ON d.loss_request_id=q.id AND d.decision='approved'
                     WHERE q.issue_id=?) AS approved_loss,
                    (SELECT COALESCE(SUM(q.requested_quantity),0) FROM process_chemical_loss_requests q
                     LEFT JOIN process_chemical_loss_decisions d ON d.loss_request_id=q.id
                     WHERE q.issue_id=? AND d.id IS NULL) AS pending_loss",
                [$issueId, $issueId, $issueId, $issueId]
            )->getRowArray();
            $remainingMilli = $this->quantityToMilli((string) $issue['issued_quantity'])
                - $this->quantityToMilli((string) $totals['consumed'])
                - $this->quantityToMilli((string) $totals['returned'])
                - $this->quantityToMilli((string) $totals['approved_loss'])
                - $this->quantityToMilli((string) $totals['pending_loss']);
            if ($this->quantityToMilli($quantity) > $remainingMilli) {
                throw new DomainException('Pemakaian aktual melebihi sisa issue setelah dikurangi consumption, return, approved loss, dan pending loss.');
            }

            $db->table('process_chemical_consumptions')->insert([
                'issue_id' => $issueId,
                'production_batch_process_id' => (int) $process['id'],
                'consumed_quantity' => $quantity,
                'unit' => $issue['unit'],
                'note' => $note !== '' ? mb_substr($note, 0, 500) : null,
                'recorded_by' => session()->get('user_id') ?: null,
                'consumed_at' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak pencatatan pemakaian aktual.');
            }
            $db->transCommit();

            return redirect()->to('/warehouse/process-chemical-consumption')
                ->with('success', 'Pemakaian aktual ' . $quantity . ' ' . $issue['unit'] . ' berhasil dicatat.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', '[ProcessChemicalConsumption::store] ' . $exception->getMessage());
            return redirect()->back()->withInput()->with('error', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Pencatatan pemakaian aktual gagal dan dibatalkan.');
        }
    }

    private function quantityToMilli(string $value): int
    {
        $parts = explode('.', number_format((float) $value, 3, '.', ''));
        return ((int) $parts[0] * 1000) + (int) ($parts[1] ?? 0);
    }

    private function normalizeQuantity(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || preg_match('/^\d+(?:[.,]\d{1,3})?$/', $value) !== 1) {
            return null;
        }
        $value = str_replace(',', '.', $value);
        if ((float) $value <= 0) {
            return null;
        }
        return number_format((float) $value, 3, '.', '');
    }
}
