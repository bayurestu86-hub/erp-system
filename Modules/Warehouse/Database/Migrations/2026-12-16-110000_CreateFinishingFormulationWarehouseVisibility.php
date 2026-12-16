<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFinishingFormulationWarehouseVisibility extends Migration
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
            'header_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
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
        $this->forge->addUniqueKey(['header_id', 'warehouse_id'], 'ff_warehouse_visibility_unique');
        $this->forge->addForeignKey('header_id', 'finishing_formulation_headers', 'id', 'CASCADE', 'RESTRICT', 'ff_wh_vis_header_fk');
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'CASCADE', 'RESTRICT', 'ff_wh_vis_warehouse_fk');
        $this->forge->createTable('finishing_formulation_warehouse_visibility', true);
    }

    public function down()
    {
        $this->forge->dropTable('finishing_formulation_warehouse_visibility', true);
    }
}
