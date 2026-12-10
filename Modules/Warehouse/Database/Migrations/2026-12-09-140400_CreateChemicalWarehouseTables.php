<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChemicalWarehouseTables extends Migration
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
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'location' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'default'    => 'active',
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
        $this->forge->addUniqueKey('code');
        $this->forge->addKey('status');
        $this->forge->createTable('chemical_warehouses', true);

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
            'chemical_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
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
        $this->forge->addUniqueKey(['warehouse_id', 'chemical_id']);
        $this->forge->addKey('chemical_id');
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('chemical_warehouse_stocks', true);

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
            'chemical_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'movement_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'quantity' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,3',
            ],
            'unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'reference' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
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
        $this->forge->addKey(['warehouse_id', 'created_at']);
        $this->forge->addKey(['chemical_id', 'created_at']);
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('chemical_stock_movements', true);
    }

    public function down()
    {
        $this->forge->dropTable('chemical_stock_movements', true);
        $this->forge->dropTable('chemical_warehouse_stocks', true);
        $this->forge->dropTable('chemical_warehouses', true);
    }
}
