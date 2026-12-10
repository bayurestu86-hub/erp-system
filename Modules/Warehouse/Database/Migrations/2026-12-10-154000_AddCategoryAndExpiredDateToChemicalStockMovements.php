<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCategoryAndExpiredDateToChemicalStockMovements extends Migration
{
    public function up()
    {
        $this->forge->addColumn('chemical_stock_movements', [
            'usage_category' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'comment'    => 'Kategori penggunaan: Produksi, Litbang, Custom',
            ],
            'expired_date' => [
                'type'    => 'DATE',
                'null'    => true,
                'comment' => 'Tanggal kadaluwarsa (default: 6 bulan dari pengambilan)',
            ],
            'batch_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'comment'    => 'Nomor batch/lot dari supplier',
            ],
        ]);

        $this->forge->addKey('usage_category');
        $this->forge->addKey('expired_date');
    }

    public function down()
    {
        $this->forge->dropColumn('chemical_stock_movements', ['usage_category', 'expired_date', 'batch_number']);
    }
}
