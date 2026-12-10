<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandChemicalMovementPurpose extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('chemical_stock_movements', [
            'movement_purpose' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('chemical_stock_movements', [
            'movement_purpose' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
        ]);
    }
}
