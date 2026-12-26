<?php

namespace Modules\Production\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Introduces production batch/process identities and connects chemical allocations
 * to an exact process detail. Existing allocations remain unlinked (NULL) until
 * they are explicitly reconciled; they are never guessed or assigned by FIFO.
 */
class CreateProductionBatchProcessStructure extends Migration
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
            'batch_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'batch_date' => ['type' => 'DATE'],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'draft',
            ],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey('batch_code', 'uq_production_batch_code');
        $this->forge->addKey(['batch_date', 'status'], false, false, 'idx_production_batch_date_status');
        $this->forge->createTable('production_batches', true);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'batch_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'process_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'process_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'formulation_detail_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'planned',
            ],
            'planned_start_at' => ['type' => 'DATETIME', 'null' => true],
            'planned_end_at' => ['type' => 'DATETIME', 'null' => true],
            'started_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey(['batch_id', 'process_code'], 'uq_production_batch_process_code');
        $this->forge->addKey(['formulation_detail_id', 'status'], false, false, 'idx_production_process_formulation');
        $this->forge->addForeignKey('batch_id', 'production_batches', 'id', 'CASCADE', 'RESTRICT', 'fk_production_process_batch');
        $this->forge->addForeignKey('formulation_detail_id', 'finishing_formulation_details', 'id', 'RESTRICT', 'RESTRICT', 'fk_production_process_formulation');
        $this->forge->createTable('production_batch_processes', true);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'batch_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'lot_code' => ['type' => 'VARCHAR', 'constraint' => 80],
            'fabric_code' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'fabric_description' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'planned_length_m' => ['type' => 'DECIMAL', 'constraint' => '18,3', 'null' => true],
            'planned_weight_kg' => ['type' => 'DECIMAL', 'constraint' => '18,3', 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey(['batch_id', 'lot_code'], 'uq_production_batch_lot');
        $this->forge->addForeignKey('batch_id', 'production_batches', 'id', 'CASCADE', 'RESTRICT', 'fk_production_lot_batch');
        $this->forge->createTable('production_batch_lots', true);

        // A lot can participate in multiple processes; a process can contain many lots.
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'production_batch_process_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'production_batch_lot_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'planned_length_m' => ['type' => 'DECIMAL', 'constraint' => '18,3', 'null' => true],
            'planned_weight_kg' => ['type' => 'DECIMAL', 'constraint' => '18,3', 'null' => true],
            'actual_length_m' => ['type' => 'DECIMAL', 'constraint' => '18,3', 'null' => true],
            'actual_weight_kg' => ['type' => 'DECIMAL', 'constraint' => '18,3', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'planned'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey(
            ['production_batch_process_id', 'production_batch_lot_id'],
            'uq_production_process_lot'
        );
        $this->forge->addForeignKey(
            'production_batch_process_id',
            'production_batch_processes',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_production_process_lot_process'
        );
        $this->forge->addForeignKey(
            'production_batch_lot_id',
            'production_batch_lots',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_production_process_lot_lot'
        );
        $this->forge->createTable('production_batch_process_lots', true);

        // Nullable for legacy allocations. New allocations must supply this key in
        // the application layer; the process detail, not FIFO or free-text reference,
        // determines which allocation can be consumed.
        $this->forge->addColumn('chemical_warehouse_period_allocations', [
            'production_batch_process_id' => [
                'type'     => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null'     => true,
            ],
        ]);
        $this->db->query(
            'ALTER TABLE chemical_warehouse_period_allocations
             ADD INDEX idx_chemical_alloc_process (production_batch_process_id),
             ADD UNIQUE KEY uq_chemical_alloc_process
                (warehouse_id, period_id, chemical_id, production_batch_process_id)'
        );
        $this->forge->addForeignKey(
            'production_batch_process_id',
            'production_batch_processes',
            'id',
            'RESTRICT',
            'RESTRICT',
            'fk_chemical_alloc_process'
        );
        $this->forge->processIndexes('chemical_warehouse_period_allocations');
    }

    public function down()
    {
        $this->forge->dropForeignKey(
            'chemical_warehouse_period_allocations',
            'fk_chemical_alloc_process'
        );
        $this->db->query(
            'ALTER TABLE chemical_warehouse_period_allocations
             DROP INDEX uq_chemical_alloc_process,
             DROP INDEX idx_chemical_alloc_process'
        );
        $this->forge->dropColumn('chemical_warehouse_period_allocations', 'production_batch_process_id');

        $this->forge->dropTable('production_batch_process_lots', true);
        $this->forge->dropTable('production_batch_lots', true);
        $this->forge->dropTable('production_batch_processes', true);
        $this->forge->dropTable('production_batches', true);
    }
}
