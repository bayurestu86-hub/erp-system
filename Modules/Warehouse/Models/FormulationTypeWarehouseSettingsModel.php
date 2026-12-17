<?php

namespace Modules\Warehouse\Models;

use CodeIgniter\Model;

class FormulationTypeWarehouseSettingsModel extends Model
{
    protected $table            = 'formulation_type_warehouse_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['formulation_type', 'warehouse_id', 'created_at'];

    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';

    public function getWarehousesByType(string $formulationType): array
    {
        return $this->where('formulation_type', $formulationType)
            ->findAll();
    }

    public function setWarehousesForType(string $formulationType, array $warehouseIds): void
    {
        // Hapus setting lama
        $this->where('formulation_type', $formulationType)->delete();

        // Insert setting baru
        if (!empty($warehouseIds)) {
            $data = [];
            $now = date('Y-m-d H:i:s');
            foreach ($warehouseIds as $warehouseId) {
                $data[] = [
                    'formulation_type' => $formulationType,
                    'warehouse_id'     => (int) $warehouseId,
                    'created_at'       => $now,
                ];
            }
            $this->insertBatch($data);
        }
    }

    public function getWarehouseIdsForType(string $formulationType): array
    {
        $results = $this->select('warehouse_id')
            ->where('formulation_type', $formulationType)
            ->findAll();

        return array_map(static fn($item) => (int) $item['warehouse_id'], $results);
    }
}
