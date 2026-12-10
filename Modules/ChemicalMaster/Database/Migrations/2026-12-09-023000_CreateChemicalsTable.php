<?php

namespace Modules\ChemicalMaster\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChemicalsTable extends Migration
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
                'constraint' => 50,
            ],
            'trade_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'usage_tags' => [
                'type' => 'TEXT',
            ],
            'supplier' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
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
        $this->forge->addKey('trade_name');
        $this->forge->addKey('supplier');
        $this->forge->createTable('chemicals', true);
    }

    public function down()
    {
        $this->forge->dropTable('chemicals', true);
    }
}
