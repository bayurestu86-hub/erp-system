<?php

namespace Modules\Production\Controllers;

use App\Controllers\BaseController;
use DomainException;
use Throwable;

class ProductionOrders extends BaseController
{
    public function index()
    {
        $orders = db_connect()->table('production_orders')
            ->select('production_orders.*, COUNT(production_order_lots.id) AS lot_count')
            ->join('production_order_lots', 'production_order_lots.production_order_id = production_orders.id', 'left')
            ->groupBy('production_orders.id')
            ->orderBy('production_orders.order_date', 'DESC')
            ->orderBy('production_orders.id', 'DESC')
            ->get()
            ->getResultArray();

        return $this->render('Modules\Production\Views\orders', [
            'title'  => 'Production Order',
            'orders' => $orders,
        ]);
    }

    public function store()
    {
        if (! $this->request->is('post')) {
            return redirect()->to('/production/orders');
        }

        $orderNo = strtoupper(trim((string) $this->request->getPost('order_no')));
        $orderDate = trim((string) $this->request->getPost('order_date'));
        $dueDate = trim((string) $this->request->getPost('due_date'));
        $customerCode = trim((string) $this->request->getPost('customer_code'));
        $customerName = trim((string) $this->request->getPost('customer_name'));
        $notes = trim((string) $this->request->getPost('notes'));
        $lots = $this->request->getPost('lots');

        $errors = [];
        if ($orderNo === '' || strlen($orderNo) > 60) {
            $errors[] = 'Nomor Production Order wajib diisi (maksimal 60 karakter).';
        }
        if (! $this->validDate($orderDate)) {
            $errors[] = 'Tanggal order tidak valid.';
        }
        if ($dueDate !== '' && (! $this->validDate($dueDate) || ($this->validDate($orderDate) && $dueDate < $orderDate))) {
            $errors[] = 'Tanggal jatuh tempo tidak valid atau lebih awal dari tanggal order.';
        }
        if (! is_array($lots) || count($lots) < 1) {
            $errors[] = 'Minimal satu Fabric Lot harus ditambahkan.';
        }

        $normalizedLots = [];
        if (is_array($lots)) {
            foreach ($lots as $index => $lot) {
                if (! is_array($lot)) {
                    $errors[] = 'Baris Fabric Lot tidak valid.';
                    continue;
                }
                $code = strtoupper(trim((string) ($lot['lot_code'] ?? '')));
                $fabric = strtoupper(trim((string) ($lot['fabric_code'] ?? '')));
                $description = trim((string) ($lot['fabric_description'] ?? ''));
                $lengthInput = $lot['planned_length_m'] ?? null;
                $weightInput = $lot['planned_weight_kg'] ?? null;
                $length = $this->decimalOrNull($lengthInput);
                $weight = $this->decimalOrNull($weightInput);
                if ($lengthInput !== null && trim((string) $lengthInput) !== '' && $length === null) {
                    $errors[] = 'Panjang meter pada lot ' . ($code ?: ($index + 1)) . ' harus berupa angka nol atau positif.';
                }
                if ($weightInput !== null && trim((string) $weightInput) !== '' && $weight === null) {
                    $errors[] = 'Berat kg pada lot ' . ($code ?: ($index + 1)) . ' harus berupa angka nol atau positif.';
                }

                if ($code === '' || strlen($code) > 80) {
                    $errors[] = 'Lot Code pada baris ' . ($index + 1) . ' wajib diisi (maksimal 80 karakter).';
                }
                if ($fabric === '' || strlen($fabric) > 80) {
                    $errors[] = 'Fabric Code pada baris ' . ($index + 1) . ' wajib diisi (maksimal 80 karakter).';
                }
                if (($length === null || $length <= 0) && ($weight === null || $weight <= 0)) {
                    $errors[] = 'Isi minimal salah satu kuantitas positif (meter atau kg) pada lot ' . ($code ?: ($index + 1)) . '.';
                }
                $normalizedLots[] = [
                    'lot_code'           => $code,
                    'fabric_code'        => $fabric,
                    'fabric_description' => $description !== '' ? $description : null,
                    'planned_length_m'   => $length,
                    'planned_weight_kg'  => $weight,
                ];
            }
        }

        $lotCodes = array_column($normalizedLots, 'lot_code');
        if (count($lotCodes) !== count(array_unique($lotCodes))) {
            $errors[] = 'Lot Code tidak boleh duplikat dalam satu Production Order.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('error', implode(' ', $errors));
        }

        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $userId = (int) session()->get('user_id');

        try {
            $db->transBegin();
            $existing = $db->table('production_orders')->where('order_no', $orderNo)->countAllResults();
            if ($existing > 0) {
                throw new DomainException('Nomor Production Order sudah digunakan.');
            }

            $db->table('production_orders')->insert([
                'order_no'      => $orderNo,
                'order_date'    => $orderDate,
                'due_date'      => $dueDate !== '' ? $dueDate : null,
                'customer_code' => $customerCode !== '' ? $customerCode : null,
                'customer_name' => $customerName !== '' ? $customerName : null,
                'status'        => 'open',
                'notes'         => $notes !== '' ? $notes : null,
                'created_by'    => $userId > 0 ? $userId : null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $orderId = (int) $db->insertID();

            foreach ($normalizedLots as $lot) {
                $db->table('production_order_lots')->insert($lot + [
                    'production_order_id' => $orderId,
                    'length_unit'          => 'm',
                    'weight_unit'          => 'kg',
                    'status'               => 'open',
                    'created_by'           => $userId > 0 ? $userId : null,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database menolak penyimpanan Production Order.');
            }
            $db->transCommit();
            return redirect()->to('/production/orders')->with('success', 'Production Order dan Fabric Lot berhasil disimpan.');
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', '[ProductionOrders::store] ' . $exception->getMessage());
            return redirect()->back()->withInput()->with('error', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Gagal menyimpan Production Order. Periksa data dan coba kembali.');
        }
    }

    public function lots(int $orderId)
    {
        $order = db_connect()->table('production_orders')->where('id', $orderId)->get()->getRowArray();
        if ($order === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Production Order tidak ditemukan.']);
        }

        $lots = db_connect()->table('production_order_lots')
            ->where('production_order_id', $orderId)
            ->orderBy('lot_code', 'ASC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON(['order' => $order, 'lots' => $lots]);
    }

    private function validDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function decimalOrNull($value): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        if (! is_numeric($value) || (float) $value < 0) {
            return null;
        }
        return round((float) $value, 3);
    }
}
