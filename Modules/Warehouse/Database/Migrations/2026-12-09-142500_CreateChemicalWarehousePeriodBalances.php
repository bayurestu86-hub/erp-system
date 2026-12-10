<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChemicalWarehousePeriodBalances extends Migration
{
    public function up()
    {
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
            'source_period_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey(['warehouse_id', 'period_id']);
        $this->forge->addKey('source_period_id');
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('period_id', 'accounting_periods', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('source_period_id', 'accounting_periods', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('chemical_warehouse_periods', true);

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
        $this->forge->addUniqueKey(['warehouse_id', 'period_id', 'chemical_id']);
        $this->forge->addKey(['period_id', 'warehouse_id']);
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('period_id', 'accounting_periods', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('chemical_warehouse_period_stocks', true);

        $this->forge->addColumn('chemical_stock_movements', [
            'period_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
        ]);
        $this->db->query('ALTER TABLE chemical_stock_movements ADD INDEX idx_chemical_stock_movements_period_id (period_id)');
    }

    public function down()
    {
        $this->forge->dropTable('chemical_warehouse_period_stocks', true);
        $this->forge->dropTable('chemical_warehouse_periods', true);
        $this->forge->dropKey('chemical_stock_movements', 'idx_chemical_stock_movements_period_id');
        $this->forge->dropColumn('chemical_stock_movements', 'period_id');
    }
}
