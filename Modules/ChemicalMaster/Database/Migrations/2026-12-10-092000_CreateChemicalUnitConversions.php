<?php

namespace Modules\ChemicalMaster\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChemicalUnitConversions extends Migration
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
            'chemical_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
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
        $this->forge->addUniqueKey(['chemical_id', 'unit']);
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('chemical_unit_conversions', true);

        $this->db->query(
            'INSERT INTO chemical_unit_conversions (chemical_id, unit, kg_factor, created_at, updated_at) '
            . 'SELECT c.id, units.unit, c.kg_conversion_factor, NOW(), NOW() '
            . 'FROM chemicals c JOIN ('
            . 'SELECT chemical_id, UPPER(TRIM(unit)) AS unit FROM chemical_warehouse_stocks '
            . 'UNION SELECT chemical_id, UPPER(TRIM(unit)) AS unit FROM chemical_warehouse_period_stocks '
            . 'UNION SELECT chemical_id, UPPER(TRIM(unit)) AS unit FROM chemical_stock_movements'
            . ') units ON units.chemical_id = c.id WHERE units.unit <> \'\''
        );
        $this->forge->dropColumn('chemicals', 'kg_conversion_factor');
    }

    public function down()
    {
        $this->forge->addColumn('chemicals', [
            'kg_conversion_factor' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,9',
                'default'    => 1,
            ],
        ]);
        $this->db->query(
            'UPDATE chemicals c SET kg_conversion_factor = COALESCE('
            . '(SELECT cv.kg_factor FROM chemical_unit_conversions cv WHERE cv.chemical_id = c.id AND cv.unit = \'KG\' LIMIT 1), '
            . '(SELECT cv.kg_factor FROM chemical_unit_conversions cv WHERE cv.chemical_id = c.id ORDER BY cv.id LIMIT 1), 1)'
        );
        $this->forge->dropTable('chemical_unit_conversions', true);
    }
}
