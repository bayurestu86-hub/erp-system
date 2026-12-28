<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Registers formulation dosage units with explicit calculation semantics.
 *
 * Existing free-text dosage_unit values are not rewritten. All seeded rules
 * start in needs_review so no theoretical quantity can be posted by assumption.
 */
class CreateChemicalDosageUnitRegistry extends Migration
{
    private const TABLE = 'chemical_dosage_unit_rules';

    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'unit_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'display_unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'basis_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'numerator_unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 12,
                'null'       => true,
            ],
            'denominator_basis' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'result_unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 12,
                'null'       => true,
            ],
            'calculation_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'required_inputs_json' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'needs_review',
            ],
            'review_note' => [
                'type' => 'TEXT',
                'null' => true,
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
        $this->forge->addUniqueKey('unit_key', 'uq_chemical_dosage_unit_key');
        $this->forge->addKey(['status', 'basis_code'], false, false, 'idx_chemical_dosage_unit_status');
        $this->forge->createTable(self::TABLE, true);

        $now = date('Y-m-d H:i:s');
        $rows = [
            [
                'unit_key' => 'g/m',
                'display_unit' => 'g/m',
                'basis_code' => 'fabric_length',
                'numerator_unit' => 'g',
                'denominator_basis' => 'm',
                'result_unit' => 'g',
                'calculation_method' => 'linear_dosage',
                'required_inputs_json' => json_encode(['actual_or_planned_length_m'], JSON_THROW_ON_ERROR),
                'review_note' => 'Pastikan dosis berarti gram bahan kimia per meter kain dan satuan stok bahan adalah gram atau memiliki konversi yang disetujui.',
            ],
            [
                'unit_key' => 'g/kg',
                'display_unit' => 'g/kg',
                'basis_code' => 'fabric_weight',
                'numerator_unit' => 'g',
                'denominator_basis' => 'kg',
                'result_unit' => 'g',
                'calculation_method' => 'weight_dosage',
                'required_inputs_json' => json_encode(['actual_or_planned_weight_kg'], JSON_THROW_ON_ERROR),
                'review_note' => 'Pastikan dosis berarti gram bahan kimia per kilogram kain.',
            ],
            [
                'unit_key' => '% owf',
                'display_unit' => '% owf',
                'basis_code' => 'fabric_weight',
                'numerator_unit' => '%',
                'denominator_basis' => 'kg',
                'result_unit' => 'kg',
                'calculation_method' => 'owf_percent',
                'required_inputs_json' => json_encode(['actual_or_planned_weight_kg', 'confirmed_mass_percent_owf'], JSON_THROW_ON_ERROR),
                'review_note' => 'Aktifkan hanya jika master formulasi menegaskan persen massa bahan terhadap berat kain (on weight of fabric).',
            ],
            [
                'unit_key' => 'g/m2',
                'display_unit' => 'g/m2',
                'basis_code' => 'fabric_area',
                'numerator_unit' => 'g',
                'denominator_basis' => 'm2',
                'result_unit' => 'g',
                'calculation_method' => 'area_dosage',
                'required_inputs_json' => json_encode(['length_m', 'fabric_width_m'], JSON_THROW_ON_ERROR),
                'review_note' => 'Membutuhkan lebar kain terverifikasi untuk menghitung luas.',
            ],
            [
                'unit_key' => 'g/m²',
                'display_unit' => 'g/m²',
                'basis_code' => 'fabric_area',
                'numerator_unit' => 'g',
                'denominator_basis' => 'm2',
                'result_unit' => 'g',
                'calculation_method' => 'area_dosage',
                'required_inputs_json' => json_encode(['length_m', 'fabric_width_m'], JSON_THROW_ON_ERROR),
                'review_note' => 'Membutuhkan lebar kain terverifikasi untuk menghitung luas.',
            ],
            [
                'unit_key' => 'g/l',
                'display_unit' => 'g/L',
                'basis_code' => 'bath_volume',
                'numerator_unit' => 'g',
                'denominator_basis' => 'l',
                'result_unit' => 'g',
                'calculation_method' => 'bath_concentration',
                'required_inputs_json' => json_encode(['bath_volume_l'], JSON_THROW_ON_ERROR),
                'review_note' => 'Membutuhkan volume bath aktual atau terencana yang tervalidasi.',
            ],
            [
                'unit_key' => 'ml/l',
                'display_unit' => 'ml/L',
                'basis_code' => 'bath_volume',
                'numerator_unit' => 'ml',
                'denominator_basis' => 'l',
                'result_unit' => 'ml',
                'calculation_method' => 'bath_concentration',
                'required_inputs_json' => json_encode(['bath_volume_l'], JSON_THROW_ON_ERROR),
                'review_note' => 'Hasil dalam mL; jangan dikonversi ke kg/L tanpa density bahan kimia yang terverifikasi.',
            ],
            [
                'unit_key' => '%',
                'display_unit' => '%',
                'basis_code' => 'unspecified',
                'numerator_unit' => null,
                'denominator_basis' => null,
                'result_unit' => null,
                'calculation_method' => 'blocked_ambiguous',
                'required_inputs_json' => null,
                'review_note' => 'Persen tanpa basis (OWF, volume, pickup, atau basis lain) tidak dapat dihitung.',
            ],
        ];

        foreach ($rows as $row) {
            $this->db->table(self::TABLE)->insert($row + [
                'status' => 'needs_review',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Absolute inventory units are intentionally not seeded as formula
        // calculation rules: their per-batch/per-lot meaning must be defined first.
    }

    public function down()
    {
        $activeRules = (int) $this->db->table(self::TABLE)
            ->where('status', 'active')
            ->countAllResults();

        if ($activeRules > 0) {
            throw new RuntimeException(
                'Cannot remove dosage unit registry while active calculation rules exist. Deactivate/review them first.'
            );
        }

        $this->forge->dropTable(self::TABLE, true);
    }
}
