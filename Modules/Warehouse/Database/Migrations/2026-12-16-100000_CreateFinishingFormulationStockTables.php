<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFinishingFormulationStockTables extends Migration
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
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT', 'ffs_period_wh_fk');
        $this->forge->addForeignKey('period_id', 'accounting_periods', 'id', 'CASCADE', 'RESTRICT', 'ffs_period_period_fk');
        $this->forge->addForeignKey('source_period_id', 'accounting_periods', 'id', 'CASCADE', 'SET NULL', 'ffs_period_source_fk');
        $this->forge->createTable('finishing_formulation_stock_periods', true);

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
            'formulation_detail_id' => [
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
        $this->forge->addUniqueKey(['warehouse_id', 'period_id', 'formulation_detail_id']);
        $this->forge->addKey(['period_id', 'warehouse_id']);
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT', 'ffs_balance_wh_fk');
        $this->forge->addForeignKey('period_id', 'accounting_periods', 'id', 'CASCADE', 'RESTRICT', 'ffs_balance_period_fk');
        $this->forge->addForeignKey('formulation_detail_id', 'finishing_formulation_details', 'id', 'CASCADE', 'RESTRICT', 'ffs_balance_detail_fk');
        $this->forge->createTable('finishing_formulation_stock_period_balances', true);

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
            'formulation_detail_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'movement_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'transaction_date' => [
                'type' => 'DATE',
            ],
            'quantity' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,3',
            ],
            'reference' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'note' => [
                'type' => 'TEXT',
                'null' => true,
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
        $this->forge->addKey(['warehouse_id', 'period_id', 'transaction_date']);
        $this->forge->addKey(['formulation_detail_id', 'period_id']);
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT', 'ffs_move_wh_fk');
        $this->forge->addForeignKey('period_id', 'accounting_periods', 'id', 'CASCADE', 'RESTRICT', 'ffs_move_period_fk');
        $this->forge->addForeignKey('formulation_detail_id', 'finishing_formulation_details', 'id', 'CASCADE', 'RESTRICT', 'ffs_move_detail_fk');
        $this->forge->createTable('finishing_formulation_stock_movements', true);
    }

    public function down()
    {
        $this->forge->dropTable('finishing_formulation_stock_movements', true);
        $this->forge->dropTable('finishing_formulation_stock_period_balances', true);
        $this->forge->dropTable('finishing_formulation_stock_periods', true);
    }
}
