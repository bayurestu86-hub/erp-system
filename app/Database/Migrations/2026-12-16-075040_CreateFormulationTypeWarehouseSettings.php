<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFormulationTypeWarehouseSettings extends Migration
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
            'formulation_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'comment'    => 'Tipe formulasi: finishing, dyeing, dll',
            ],
            'warehouse_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey(['formulation_type', 'warehouse_id'], 'ft_warehouse_settings_unique');
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT', 'ft_warehouse_settings_fk');
        $this->forge->createTable('formulation_type_warehouse_settings', true);
    }

    public function down()
    {
        $this->forge->dropTable('formulation_type_warehouse_settings', true);
    }
}
