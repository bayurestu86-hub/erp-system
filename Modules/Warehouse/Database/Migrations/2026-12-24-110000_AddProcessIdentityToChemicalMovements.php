<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Adds process identity to chemical movement ledger rows. This protects
 * process-scoped allocation/release movements from legacy edit/delete logic.
 */
class AddProcessIdentityToChemicalMovements extends Migration
{
    public function up()
    {
        $this->forge->addColumn('chemical_stock_movements', [
            'production_batch_process_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
        ]);
        $this->db->query(
            'ALTER TABLE chemical_stock_movements
             ADD INDEX idx_chemical_movement_process (production_batch_process_id)'
        );
        $this->forge->addForeignKey(
            'production_batch_process_id',
            'production_batch_processes',
            'id',
            'RESTRICT',
            'RESTRICT',
            'fk_chemical_movement_process'
        );
        $this->forge->processIndexes('chemical_stock_movements');
    }

    public function down()
    {
        $linked = $this->db->table('chemical_stock_movements')
            ->where('production_batch_process_id IS NOT NULL', null, false)
            ->countAllResults();
        if ($linked > 0) {
            throw new RuntimeException(
                'Cannot remove process identity while process-scoped chemical movement history exists.'
            );
        }

        $this->forge->dropForeignKey('chemical_stock_movements', 'fk_chemical_movement_process');
        $this->db->query(
            'ALTER TABLE chemical_stock_movements DROP INDEX idx_chemical_movement_process'
        );
        $this->forge->dropColumn('chemical_stock_movements', 'production_batch_process_id');
    }
}
