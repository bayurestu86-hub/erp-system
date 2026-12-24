<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use App\Libraries\AccountingPeriodContext;
use DomainException;
use Throwable;

class ProcessChemicalReconciliation extends BaseController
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
        $rows = [];
        $pendingLosses = [];
        if ($period !== null) {
            $rows = db_connect()->query(
                "SELECT i.id AS issue_id, i.issued_quantity, i.unit, i.period_id, i.production_batch_process_id,
                        i.warehouse_id, i.chemical_id, b.batch_code, p.process_code, c.part_no, c.trade_name,
                        w.code AS warehouse_code, w.name AS warehouse_name,
                        COALESCE(u.used,0) AS consumed_quantity, COALESCE(r.returned,0) AS returned_quantity,
                        COALESCE(l.approved,0) AS approved_loss, COALESCE(l.pending,0) AS pending_loss,
                        (i.issued_quantity - COALESCE(u.used,0) - COALESCE(r.returned,0) - COALESCE(l.approved,0) - COALESCE(l.pending,0)) AS pending_quantity
                 FROM process_chemical_issues i
                 JOIN production_batch_processes p ON p.id=i.production_batch_process_id
                 JOIN production_batches b ON b.id=p.batch_id
                 JOIN chemicals c ON c.id=i.chemical_id
                 JOIN chemical_warehouses w ON w.id=i.warehouse_id
                 LEFT JOIN (SELECT issue_id,SUM(consumed_quantity) used FROM process_chemical_consumptions GROUP BY issue_id) u ON u.issue_id=i.id
                 LEFT JOIN (SELECT issue_id,SUM(returned_quantity) returned FROM process_chemical_returns GROUP BY issue_id) r ON r.issue_id=i.id
                 LEFT JOIN (
                    SELECT q.issue_id,
                           SUM(CASE WHEN d.decision='approved' THEN q.requested_quantity ELSE 0 END) approved,
                           SUM(CASE WHEN d.id IS NULL THEN q.requested_quantity ELSE 0 END) pending
                    FROM process_chemical_loss_requests q
                    LEFT JOIN process_chemical_loss_decisions d ON d.loss_request_id=q.id
                    GROUP BY q.issue_id
                 ) l ON l.issue_id=i.id
                 WHERE i.period_id=? ORDER BY i.issued_at DESC,i.id DESC",
                [(int) $period['id']]
            )->getResultArray();

            $pendingLosses = db_connect()->query(
                "SELECT q.id,q.issue_id,q.requested_quantity,q.unit,q.reason,q.requested_at,
                        b.batch_code,p.process_code,c.trade_name
                 FROM process_chemical_loss_requests q
                 JOIN process_chemical_issues i ON i.id=q.issue_id
                 JOIN production_batch_processes p ON p.id=q.production_batch_process_id
                 JOIN production_batches b ON b.id=p.batch_id
                 JOIN chemicals c ON c.id=i.chemical_id
                 LEFT JOIN process_chemical_loss_decisions d ON d.loss_request_id=q.id
                 WHERE i.period_id=? AND d.id IS NULL ORDER BY q.requested_at ASC",
                [(int) $period['id']]
            )->getResultArray();
        }

        return $this->render('Modules\\Warehouse\\Views\\process_chemical_reconciliation', [
            'title' => 'Chemical Return & Loss Control',
            'periodContext' => $context,
            'period' => $period,
            'rows' => $rows,
            'pendingLosses' => $pendingLosses,
        ]);
    }

    public function storeReturn()
    {
        $issueId = filter_var($this->request->getPost('issue_id'), FILTER_VALIDATE_INT);
        $quantity = $this->normalizeQuantity((string) $this->request->getPost('quantity'));
        $note = trim((string) $this->request->getPost('note'));
        if ($issueId === false || $issueId < 1 || $quantity === null) {
            return redirect()->back()->withInput()->with('error', 'Data return tidak valid.');
        }

        $db = db_connect();
        try {
            $period = $this->periodContext->requireWritablePeriod(date('Y-m-d'));
            $db->transBegin();
            $periodRow = $db->query('SELECT id,status FROM accounting_periods WHERE id=? FOR UPDATE', [(int) $period['id']])->getRowArray();
            if ($periodRow === null || $periodRow['status'] !== 'open') {
                throw new DomainException('Periode akuntansi tidak terbuka.');
            }
            $identity = $db->table('process_chemical_issues')->select('production_batch_process_id')->where('id', $issueId)->where('period_id', (int) $period['id'])->get()->getRowArray();
            if ($identity === null) throw new DomainException('Issue tidak ditemukan pada periode aktif.');
            $process = $db->query('SELECT id,status FROM production_batch_processes WHERE id=? FOR UPDATE', [(int) $identity['production_batch_process_id']])->getRowArray();
            $issue = $this->lockIssue($db, $issueId, (int) $period['id']);
            if ($process === null || ! in_array($process['status'], ['in_progress','completed'], true)) {
                throw new DomainException('Return hanya dapat dicatat untuk proses yang sedang berjalan atau selesai.');
            }
            $stock = $db->query(
                'SELECT s.quantity,s.allocated_quantity,s.unit,w.status AS warehouse_status
                 FROM chemical_warehouse_period_stocks s JOIN chemical_warehouses w ON w.id=s.warehouse_id
                 WHERE s.warehouse_id=? AND s.period_id=? AND s.chemical_id=? FOR UPDATE',
                [(int) $issue['warehouse_id'], (int) $period['id'], (int) $issue['chemical_id']]
            )->getRowArray();
            if ($stock === null || $stock['warehouse_status'] !== 'active' || strtoupper($stock['unit']) !== strtoupper($issue['unit'])) {
                throw new DomainException('Saldo gudang asal tidak tersedia, tidak aktif, atau satuannya berbeda.');
            }
            $totals = $this->totals($db, $issueId);
            $available = $this->milli($issue['issued_quantity']) - $totals['consumed'] - $totals['returned'] - $totals['approved'] - $totals['pending'];
            $qty = $this->milli($quantity);
            if ($qty > $available) {
                throw new DomainException('Jumlah return melebihi sisa issue setelah pemakaian dan loss yang masih menunggu persetujuan.');
            }
            $db->query('UPDATE chemical_warehouse_period_stocks SET quantity=quantity+?,updated_at=NOW() WHERE warehouse_id=? AND period_id=? AND chemical_id=?',
                [$quantity,(int)$issue['warehouse_id'],(int)$period['id'],(int)$issue['chemical_id']]);
            $now = date('Y-m-d H:i:s');
            $db->table('chemical_stock_movements')->insert([
                'warehouse_id'=>(int)$issue['warehouse_id'],'period_id'=>(int)$period['id'],'chemical_id'=>(int)$issue['chemical_id'],
                'production_batch_process_id'=>(int)$issue['production_batch_process_id'],'movement_type'=>'in','movement_purpose'=>'production',
                'quantity'=>$quantity,'unit'=>$issue['unit'],'reference'=>'RETURN-ISSUE-'.$issueId,
                'note'=>'Return chemical dari production issue #'.$issueId.($note!==''?' — '.mb_substr($note,0,450):''),
                'created_by'=>session()->get('user_id')?:null,'created_at'=>$now,
            ]);
            $movementId=(int)$db->insertID();
            $db->table('process_chemical_returns')->insert([
                'issue_id'=>$issueId,'production_batch_process_id'=>(int)$issue['production_batch_process_id'],
                'movement_id'=>$movementId,'returned_quantity'=>$quantity,'unit'=>$issue['unit'],
                'note'=>$note!==''?mb_substr($note,0,500):null,'recorded_by'=>session()->get('user_id')?:null,'returned_at'=>$now,
            ]);
            $this->commit($db);
            return redirect()->to('/warehouse/process-chemical-reconciliation')->with('success','Return '.$quantity.' '.$issue['unit'].' berhasil dicatat dan stok gudang bertambah.');
        } catch (Throwable $e) {
            $db->transRollback(); log_message('error','[ProcessChemicalReconciliation::storeReturn] '.$e->getMessage());
            return redirect()->back()->withInput()->with('error',$e instanceof DomainException?$e->getMessage():'Transaksi return gagal dan dibatalkan.');
        }
    }

    public function requestLoss()
    {
        $issueId=filter_var($this->request->getPost('issue_id'),FILTER_VALIDATE_INT);
        $quantity=$this->normalizeQuantity((string)$this->request->getPost('quantity'));
        $reason=trim((string)$this->request->getPost('reason'));
        if($issueId===false||$issueId<1||$quantity===null||$reason==='') return redirect()->back()->withInput()->with('error','Jumlah dan alasan loss wajib diisi.');
        $db=db_connect();
        try{
            $period=$this->periodContext->requireWritablePeriod(date('Y-m-d')); $db->transBegin();
            $pr=$db->query('SELECT id,status FROM accounting_periods WHERE id=? FOR UPDATE',[(int)$period['id']])->getRowArray();
            if($pr===null||$pr['status']!=='open') throw new DomainException('Periode akuntansi tidak terbuka.');
            $issue=$this->lockIssue($db,$issueId,(int)$period['id']);
            $totals=$this->totals($db,$issueId);
            if($this->milli($quantity)>$this->milli($issue['issued_quantity'])-$totals['consumed']-$totals['returned']-$totals['approved']-$totals['pending']) throw new DomainException('Loss request melebihi saldo issue yang belum direkonsiliasi.');
            $db->table('process_chemical_loss_requests')->insert([
                'issue_id'=>$issueId,'production_batch_process_id'=>(int)$issue['production_batch_process_id'],
                'requested_quantity'=>$quantity,'unit'=>$issue['unit'],'reason'=>mb_substr($reason,0,500),
                'requested_by'=>session()->get('user_id')?:null,'requested_at'=>date('Y-m-d H:i:s'),
            ]);
            $this->commit($db);
            return redirect()->to('/warehouse/process-chemical-reconciliation')->with('success','Loss request tersimpan dan menunggu persetujuan admin.');
        }catch(Throwable $e){$db->transRollback();log_message('error','[ProcessChemicalReconciliation::requestLoss] '.$e->getMessage());
            return redirect()->back()->withInput()->with('error',$e instanceof DomainException?$e->getMessage():'Loss request gagal disimpan.');}
    }

    public function decideLoss()
    {
        $requestId=filter_var($this->request->getPost('request_id'),FILTER_VALIDATE_INT);
        $decision=trim((string)$this->request->getPost('decision'));
        $note=trim((string)$this->request->getPost('decision_note'));
        if($requestId===false||$requestId<1||!in_array($decision,['approved','rejected'],true)) return redirect()->back()->with('error','Keputusan loss tidak valid.');
        $db=db_connect();
        try{
            $period=$this->periodContext->requireWritablePeriod(date('Y-m-d'));$db->transBegin();
            $pr=$db->query('SELECT id,status FROM accounting_periods WHERE id=? FOR UPDATE',[(int)$period['id']])->getRowArray();
            if($pr===null||$pr['status']!=='open') throw new DomainException('Periode akuntansi tidak terbuka.');
            $identity=$db->table('process_chemical_loss_requests')->select('issue_id,requested_by')->where('id',$requestId)->get()->getRowArray();
            if($identity===null) throw new DomainException('Loss request tidak ditemukan.');
            $actorId=(int)(session()->get('user_id')?:0);
            if($actorId>0 && (int)($identity['requested_by']??0)===$actorId) throw new DomainException('Maker-checker: pembuat loss request tidak boleh menyetujui atau menolak request miliknya sendiri.');
            $issue=$this->lockIssue($db,(int)$identity['issue_id'],(int)$period['id']);
            $request=$db->query('SELECT id,requested_quantity FROM process_chemical_loss_requests WHERE id=? FOR UPDATE',[$requestId])->getRowArray();
            if($request===null) throw new DomainException('Loss request tidak ditemukan.');
            $exists=$db->table('process_chemical_loss_decisions')->where('loss_request_id',$requestId)->countAllResults();
            if($exists>0) throw new DomainException('Loss request sudah diputuskan.');
            if($decision==='approved'){
                $totals=$this->totals($db,(int)$issue['id']);
                $qty=$this->milli($request['requested_quantity']);
                $available=$this->milli($issue['issued_quantity'])-$totals['consumed']-$totals['returned']-$totals['approved']-max(0,$totals['pending']-$this->milli($request['requested_quantity']));
                if($qty>$available) throw new DomainException('Loss tidak dapat disetujui karena saldo issue telah berubah.');
            }
            $db->table('process_chemical_loss_decisions')->insert([
                'loss_request_id'=>$requestId,'decision'=>$decision,'decision_note'=>$note!==''?mb_substr($note,0,500):null,
                'decided_by'=>session()->get('user_id')?:null,'decided_at'=>date('Y-m-d H:i:s'),
            ]);
            $this->commit($db);
            return redirect()->to('/warehouse/process-chemical-reconciliation')->with('success','Keputusan loss '.$decision.' berhasil dicatat.');
        }catch(Throwable $e){$db->transRollback();log_message('error','[ProcessChemicalReconciliation::decideLoss] '.$e->getMessage());
            return redirect()->back()->with('error',$e instanceof DomainException?$e->getMessage():'Keputusan loss gagal disimpan.');}
    }

    private function lockIssue($db,int $id,int $periodId):array
    {
        $row=$db->query('SELECT * FROM process_chemical_issues WHERE id=? AND period_id=? FOR UPDATE',[$id,$periodId])->getRowArray();
        if($row===null) throw new DomainException('Issue tidak ditemukan pada periode aktif. Transaksi lintas periode tidak diizinkan.');
        return $row;
    }

    private function totals($db,int $issueId):array
    {
        $used=$db->query('SELECT COALESCE(SUM(consumed_quantity),0) total FROM process_chemical_consumptions WHERE issue_id=?',[$issueId])->getRowArray();
        $returned=$db->query('SELECT COALESCE(SUM(returned_quantity),0) total FROM process_chemical_returns WHERE issue_id=?',[$issueId])->getRowArray();
        $loss=$db->query("SELECT COALESCE(SUM(q.requested_quantity),0) total FROM process_chemical_loss_requests q JOIN process_chemical_loss_decisions d ON d.loss_request_id=q.id AND d.decision='approved' WHERE q.issue_id=?",[$issueId])->getRowArray();
        $pending=$db->query('SELECT COALESCE(SUM(q.requested_quantity),0) total FROM process_chemical_loss_requests q LEFT JOIN process_chemical_loss_decisions d ON d.loss_request_id=q.id WHERE q.issue_id=? AND d.id IS NULL',[$issueId])->getRowArray();
        return ['consumed'=>$this->milli($used['total']),'returned'=>$this->milli($returned['total']),'approved'=>$this->milli($loss['total']),'pending'=>$this->milli($pending['total'])];
    }

    private function commit($db):void
    {
        if($db->transStatus()===false) throw new \RuntimeException('Database menolak transaksi.');
        $db->transCommit();
    }
    private function milli($value):int
    {
        $parts=explode('.',number_format((float)$value,3,'.',''));
        return ((int)$parts[0]*1000)+(int)($parts[1]??0);
    }
    private function normalizeQuantity(string $value):?string
    {
        $value=trim($value);
        if($value===''||preg_match('/^\d+(?:[.,]\d{1,3})?$/',$value)!==1) return null;
        $value=str_replace(',','.',$value);
        if((float)$value<=0) return null;
        return number_format((float)$value,3,'.','');
    }
}
