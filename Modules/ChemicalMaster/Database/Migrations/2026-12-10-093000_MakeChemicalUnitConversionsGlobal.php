<?php

namespace Modules\ChemicalMaster\Database\Migrations;

use CodeIgniter\Database\Migration;

class MakeChemicalUnitConversionsGlobal extends Migration
{
    public function up()
    {
        $this->forge->renameTable('chemical_unit_conversions', 'chemical_unit_conversions_legacy');

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'kg_factor' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,9',
                'default'    => 1,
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
        $this->forge->addUniqueKey('unit');
        $this->forge->createTable('chemical_unit_conversions', true);

        $this->db->query(
            'INSERT INTO chemical_unit_conversions (unit, kg_factor, created_at, updated_at) '
            . 'SELECT UPPER(TRIM(unit)), MIN(kg_factor), NOW(), NOW() '
            . 'FROM chemical_unit_conversions_legacy '
            . 'GROUP BY UPPER(TRIM(unit)) '
            . 'HAVING COUNT(DISTINCT kg_factor) = 1'
        );
    }

    public function down()
    {
        $this->forge->dropTable('chemical_unit_conversions', true);
        $this->forge->renameTable('chemical_unit_conversions_legacy', 'chemical_unit_conversions');
    }
}
