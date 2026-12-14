<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFinishingFormulationTables extends Migration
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
            'part_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'group_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'process_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'segment' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'application_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'note' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'default'    => 'active',
            ],
            'document_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'version' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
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
        $this->forge->addUniqueKey('part_no');
        $this->forge->addKey(['group_name', 'process_name']);
        $this->forge->addKey('status');
        $this->forge->createTable('chemical_finishing_formulations', true);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'formulation_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'chemical_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'dosage' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,6',
            ],
            'dosage_unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'sequence' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 1,
            ],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addKey(['formulation_id', 'sequence']);
        $this->forge->addKey('chemical_id');
        $this->forge->addForeignKey('formulation_id', 'chemical_finishing_formulations', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('chemical_finishing_formulation_items', true);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'formulation_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'version' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'snapshot_json' => [
                'type' => 'LONGTEXT',
            ],
            'changed_by' => [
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
        $this->forge->addUniqueKey(['formulation_id', 'version']);
        $this->forge->addForeignKey('formulation_id', 'chemical_finishing_formulations', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('chemical_finishing_formulation_versions', true);
    }

    public function down()
    {
        $this->forge->dropTable('chemical_finishing_formulation_versions', true);
        $this->forge->dropTable('chemical_finishing_formulation_items', true);
        $this->forge->dropTable('chemical_finishing_formulations', true);
    }
}
