<?php

namespace Modules\Warehouse\Models;

use CodeIgniter\Model;

class ChemicalWarehouseModel extends Model
{
    protected $table            = 'chemical_warehouses';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = ['code', 'name', 'location', 'description', 'status'];
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $validationRules  = [
        'code'   => 'required|min_length[2]|max_length[30]',
        'name'   => 'required|min_length[2]|max_length[120]',
        'location' => 'permit_empty|max_length[255]',
        'status' => 'required|in_list[active,inactive]',
    ];
}
