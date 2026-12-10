<?php

namespace Modules\ChemicalMaster\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddChemicalKgConversionFactor extends Migration
{
    public function up()
    {
        $this->forge->addColumn('chemicals', [
            'kg_conversion_factor' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,9',
                'default'    => 1,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('chemicals', 'kg_conversion_factor');
    }
}
