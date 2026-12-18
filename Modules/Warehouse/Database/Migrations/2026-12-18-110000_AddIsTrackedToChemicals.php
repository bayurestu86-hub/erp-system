<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menandai kimia yang tidak dilacak stoknya (non-tracked), contohnya Air.
 * Kimia non-tracked tidak punya saldo, tidak bisa dialokasikan, dan tidak dipotong saat produksi.
 */
class AddIsTrackedToChemicals extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('is_tracked', 'chemicals')) {
            $this->forge->addColumn('chemicals', [
                'is_tracked' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'null'       => false,
                    'default'    => 1,
                    'after'      => 'supplier',
                ],
            ]);
        }

        $exists = $this->db->table('chemicals')->where('part_no', 'AIR')->countAllResults() > 0;
        if (! $exists) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('chemicals')->insert([
                'part_no'     => 'AIR',
                'trade_name'  => 'Air',
                'usage_tags'  => 'Air',
                'supplier'    => '',
                'is_tracked'  => 0,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        } else {
            $this->db->table('chemicals')->where('part_no', 'AIR')->update(['is_tracked' => 0]);
        }
    }

    public function down()
    {
        $this->db->table('chemicals')->where('part_no', 'AIR')->where('is_tracked', 0)->delete();
        if ($this->db->fieldExists('is_tracked', 'chemicals')) {
            $this->forge->dropColumn('chemicals', 'is_tracked');
        }
    }
}
