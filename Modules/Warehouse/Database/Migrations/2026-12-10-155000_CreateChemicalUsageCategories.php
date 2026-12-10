<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChemicalUsageCategories extends Migration
{
    public function up()
    {
        // Tabel untuk kategori penggunaan
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'category_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'is_system' => [
                'type'    => 'BOOLEAN',
                'default' => false,
                'comment' => 'System category (tidak bisa dihapus)',
            ],
            'is_active' => [
                'type'    => 'BOOLEAN',
                'default' => true,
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
        $this->forge->addUniqueKey('category_name');
        $this->forge->createTable('chemical_usage_categories', true);

        // Insert default categories
        $this->db->table('chemical_usage_categories')->insertBatch([
            [
                'category_name' => 'Produksi',
                'is_system'     => true,
                'is_active'     => true,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ],
            [
                'category_name' => 'Litbang',
                'is_system'     => true,
                'is_active'     => true,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ],
        ]);

        // Tabel konfigurasi expired date
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'config_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'config_value' => [
                'type' => 'TEXT',
            ],
            'config_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'string',
                'comment'    => 'string, integer, boolean, json',
            ],
            'description' => [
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
        $this->forge->addUniqueKey('config_key');
        $this->forge->createTable('chemical_warehouse_configs', true);

        // Insert default config
        $this->db->table('chemical_warehouse_configs')->insert([
            'config_key'   => 'default_expiry_months',
            'config_value' => '6',
            'config_type'  => 'integer',
            'description'  => 'Default expired date dalam bulan setelah pengambilan (default: 6 bulan)',
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('chemical_usage_categories', true);
        $this->forge->dropTable('chemical_warehouse_configs', true);
    }
}
