<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;
use Modules\Warehouse\Models\FormulationTypeWarehouseSettingsModel;

class DyeingFormulations extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $warehouses = $db->table('chemical_warehouses')
            ->select('id, code, name')
            ->where('status', 'active')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $settingsModel = new FormulationTypeWarehouseSettingsModel();
        $assignedWarehouses = $settingsModel->getWarehouseIdsForType('dyeing');

        return $this->render('Modules\Warehouse\Views\dyeing_formulations', [
            'title'              => 'Master Formulasi Dyeing',
            'warehouses'         => $warehouses,
            'assignedWarehouses' => $assignedWarehouses,
        ]);
    }

    public function warehouseSettings()
    {
        try {
            if (!$this->request->is('post')) {
                return redirect()->back();
            }

            $warehouseId = $this->request->getPost('warehouse_id');
            $warehouseIds = [];
            
            if ($warehouseId !== null && $warehouseId !== '') {
                $warehouseId = (int) $warehouseId;
                if ($warehouseId > 0) {
                    $warehouseIds = [$warehouseId];
                }
            }

            $settingsModel = new FormulationTypeWarehouseSettingsModel();
            $settingsModel->setWarehousesForType('dyeing', $warehouseIds);

            // Jika request dari AJAX, return JSON
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'status'  => 'success',
                    'message' => 'Pengaturan visibilitas gudang berhasil disimpan.',
                ]);
            }

            // Jika request normal, redirect dengan flash message
            return redirect()->to('warehouse/dyeing-formulations')
                ->with('success', 'Pengaturan visibilitas gudang berhasil diperbarui.');
        } catch (\Exception $e) {
            log_message('error', '[DyeingFormulations::warehouseSettings] ' . $e->getMessage());
            
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Gagal menyimpan pengaturan gudang: ' . $e->getMessage(),
                ]);
            }

            return redirect()->back()
                ->with('error', 'Gagal menyimpan pengaturan gudang.');
        }
    }
}
