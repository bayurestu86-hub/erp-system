<?php

namespace Modules\Accounting\Models;

use CodeIgniter\Model;

class AccountingPeriodModel extends Model
{
    protected $table            = 'accounting_periods';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'start_date', 'end_date', 'status'];
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
}
