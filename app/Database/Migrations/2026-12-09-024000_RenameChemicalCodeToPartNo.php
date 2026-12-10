<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RenameChemicalCodeToPartNo extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('chemicals', [
            'code' => [
                'name'       => 'part_no',
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('chemicals', [
            'part_no' => [
                'name'       => 'code',
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
        ]);
    }
}
