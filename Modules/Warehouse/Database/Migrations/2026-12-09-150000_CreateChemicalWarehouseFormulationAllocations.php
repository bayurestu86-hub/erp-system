<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChemicalWarehouseFormulationAllocations extends Migration
{
    public function up()
    {
        $this->forge->addColumn('chemical_warehouse_period_stocks', [
            'opening_available_quantity' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,3',
                'default'    => 0,
            ],
        ]);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'warehouse_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'period_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'chemical_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'formulation_reference' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'opening_quantity' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,3',
                'default'    => 0,
            ],
            'quantity' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,3',
                'default'    => 0,
            ],
            'unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey(['warehouse_id', 'period_id', 'chemical_id', 'formulation_reference']);
        $this->forge->addKey(['period_id', 'warehouse_id', 'chemical_id']);
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('period_id', 'accounting_periods', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('chemical_warehouse_period_allocations', true);

        $this->db->query(
            "INSERT INTO chemical_warehouse_period_allocations "
            . '(warehouse_id, period_id, chemical_id, formulation_reference, opening_quantity, quantity, unit, created_at, updated_at) '
            . "SELECT warehouse_id, period_id, chemical_id, reference, "
            . "SUM(CASE WHEN movement_type = 'opening_allocate' THEN quantity ELSE 0 END), "
            . "SUM(CASE WHEN movement_type IN ('allocate', 'opening_allocate') THEN quantity "
            . "WHEN movement_type = 'release' THEN -quantity ELSE 0 END), "
            . "MAX(unit), MIN(created_at), MAX(created_at) "
            . "FROM chemical_stock_movements "
            . "WHERE movement_type IN ('allocate', 'opening_allocate', 'release') AND reference IS NOT NULL "
            . 'GROUP BY warehouse_id, period_id, chemical_id, reference '
            . "HAVING SUM(CASE WHEN movement_type IN ('allocate', 'opening_allocate') THEN quantity "
            . "WHEN movement_type = 'release' THEN -quantity ELSE 0 END) > 0"
        );
        $this->db->query(
            'UPDATE chemical_warehouse_period_stocks s '
            . 'SET opening_available_quantity = s.opening_quantity - s.opening_allocated_quantity'
        );
    }

    public function down()
    {
        $this->forge->dropTable('chemical_warehouse_period_allocations', true);
        $this->forge->dropColumn('chemical_warehouse_period_stocks', 'opening_available_quantity');
    }
}
