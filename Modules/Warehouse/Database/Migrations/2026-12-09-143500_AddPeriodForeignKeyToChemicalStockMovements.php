<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPeriodForeignKeyToChemicalStockMovements extends Migration
{
    public function up()
    {
        $this->db->query(
            'ALTER TABLE chemical_stock_movements '
            . 'ADD CONSTRAINT fk_chemical_stock_movements_period_id '
            . 'FOREIGN KEY (period_id) REFERENCES accounting_periods(id) '
            . 'ON UPDATE CASCADE ON DELETE SET NULL'
        );
    }

    public function down()
    {
        $this->forge->dropForeignKey('chemical_stock_movements', 'fk_chemical_stock_movements_period_id');
    }
}
