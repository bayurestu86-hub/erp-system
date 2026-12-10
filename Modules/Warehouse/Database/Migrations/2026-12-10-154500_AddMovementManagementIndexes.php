<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMovementManagementIndexes extends Migration
{
    public function up()
    {
        // Index untuk query movement by ID dengan period check
        $this->db->query(
            'ALTER TABLE chemical_stock_movements '
            . 'ADD INDEX idx_movement_management (id, warehouse_id, period_id)'
        );
    }

    public function down()
    {
        $this->forge->dropKey('chemical_stock_movements', 'idx_movement_management');
    }
}
