<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddChemicalStockAllocationAndTransferFields extends Migration
{
    public function up()
    {
        $this->forge->addColumn('chemical_warehouse_period_stocks', [
            'allocated_quantity' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,3',
                'default'    => 0,
            ],
            'opening_allocated_quantity' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,3',
                'default'    => 0,
            ],
        ]);

        $this->forge->modifyColumn('chemical_stock_movements', [
            'movement_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
        ]);
        $this->forge->addColumn('chemical_stock_movements', [
            'movement_purpose' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'counterpart_warehouse_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'movement_group_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 36,
                'null'       => true,
            ],
        ]);
        $this->forge->addKey('counterpart_warehouse_id', false, false, 'idx_chemical_stock_movements_counterpart');
        $this->forge->addForeignKey(
            'counterpart_warehouse_id',
            'chemical_warehouses',
            'id',
            'CASCADE',
            'SET NULL',
            'fk_chemical_stock_movements_counterpart_warehouse'
        );
        $this->forge->processIndexes('chemical_stock_movements');
    }

    public function down()
    {
        $this->forge->dropForeignKey(
            'chemical_stock_movements',
            'fk_chemical_stock_movements_counterpart_warehouse'
        );
        $this->forge->dropColumn('chemical_stock_movements', [
            'movement_purpose',
            'counterpart_warehouse_id',
            'movement_group_id',
        ]);
        $this->forge->dropColumn('chemical_warehouse_period_stocks', [
            'allocated_quantity',
            'opening_allocated_quantity',
        ]);
    }
}
