<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTagsAndLastUsedToFinishingFormulations extends Migration
{
    public function up()
    {
        $this->forge->addColumn('chemical_finishing_formulations', [
            'tag' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'Produksi',
            ],
            'last_used' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('chemical_finishing_formulations', ['tag', 'last_used']);
    }
}
