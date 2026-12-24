<?php

namespace Modules\Production\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds canonical Production Order / Fabric Lot identities and strengthens
 * process-to-lot batch integrity. Existing batch lots remain valid with a
 * NULL source_lot_id until explicitly reconciled.
 */
class CreateProductionOrderAndFabricLotFoundation extends Migration
{
    public function up()
    {
        // Refuse to proceed before any DDL if historical assignments are inconsistent.
        $invalid = $this->db->query(
            'SELECT COUNT(*) AS total
             FROM production_batch_process_lots pl
             INNER JOIN production_batch_processes p ON p.id = pl.production_batch_process_id
             INNER JOIN production_batch_lots l ON l.id = pl.production_batch_lot_id
             WHERE p.batch_id <> l.batch_id'
        )->getRowArray();

        if ((int) ($invalid['total'] ?? 0) > 0) {
            throw new \RuntimeException(
                'Cannot enforce same-batch process-lot integrity: existing cross-batch assignments require manual reconciliation.'
            );
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'order_no' => ['type' => 'VARCHAR', 'constraint' => 60],
            'order_date' => ['type' => 'DATE'],
            'due_date' => ['type' => 'DATE', 'null' => true],
            'customer_code' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'customer_name' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'draft'],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey('order_no', 'uq_production_order_no');
        $this->forge->addKey(['order_date', 'status'], false, false, 'idx_production_order_date_status');
        $this->forge->createTable('production_orders', true);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'production_order_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'lot_code' => ['type' => 'VARCHAR', 'constraint' => 80],
            'fabric_code' => ['type' => 'VARCHAR', 'constraint' => 80],
            'fabric_description' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'planned_length_m' => ['type' => 'DECIMAL', 'constraint' => '18,3', 'null' => true],
            'planned_weight_kg' => ['type' => 'DECIMAL', 'constraint' => '18,3', 'null' => true],
            'length_unit' => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'm'],
            'weight_unit' => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'kg'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey(['production_order_id', 'lot_code'], 'uq_production_order_lot_code');
        $this->forge->addKey(['fabric_code', 'status'], false, false, 'idx_production_order_lot_fabric');
        $this->forge->addForeignKey(
            'production_order_id',
            'production_orders',
            'id',
            'CASCADE',
            'RESTRICT',
            'fk_production_order_lot_order'
        );
        $this->forge->createTable('production_order_lots', true);

        // Lot codes are not globally unique across Production Orders.
        // Batch membership is identified by the canonical source_lot_id instead.
        $this->db->query(
            'ALTER TABLE production_batch_lots
             DROP INDEX uq_production_batch_lot,
             ADD INDEX idx_production_batch_lot_code (batch_id, lot_code)'
        );

        // Canonical source reference for new batch-lot records. Legacy rows stay NULL.
        $this->forge->addColumn('production_batch_lots', [
            'source_lot_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
        ]);
        $this->db->query(
            'ALTER TABLE production_batch_lots
             ADD INDEX idx_production_batch_lot_source (source_lot_id)'
        );
        $this->forge->addForeignKey(
            'source_lot_id',
            'production_order_lots',
            'id',
            'RESTRICT',
            'RESTRICT',
            'fk_production_batch_lot_source'
        );
        $this->db->query(
            'ALTER TABLE production_batch_lots
             ADD UNIQUE KEY uq_production_batch_source_lot (batch_id, source_lot_id)'
        );
        $this->forge->processIndexes('production_batch_lots');

        // Formulation process names are stored up to 150 characters in the master.
        $this->db->query(
            'ALTER TABLE production_batch_processes
             MODIFY process_type VARCHAR(150) NOT NULL'
        );

        // Composite parent keys make it possible to enforce same-batch membership.
        $this->db->query(
            'ALTER TABLE production_batch_processes
             ADD UNIQUE KEY uq_production_process_id_batch (id, batch_id)'
        );
        $this->db->query(
            'ALTER TABLE production_batch_lots
             ADD UNIQUE KEY uq_production_lot_id_batch (id, batch_id)'
        );

        $this->forge->addColumn('production_batch_process_lots', [
            'batch_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
        ]);
        $this->db->query(
            'UPDATE production_batch_process_lots pl
             INNER JOIN production_batch_processes p ON p.id = pl.production_batch_process_id
             SET pl.batch_id = p.batch_id'
        );

        // Refuse to add composite constraints if historical rows are inconsistent.
        $invalid = $this->db->query(
            'SELECT COUNT(*) AS total
             FROM production_batch_process_lots pl
             INNER JOIN production_batch_processes p ON p.id = pl.production_batch_process_id
             INNER JOIN production_batch_lots l ON l.id = pl.production_batch_lot_id
             WHERE p.batch_id <> l.batch_id OR pl.batch_id <> p.batch_id'
        )->getRowArray();

        if ((int) ($invalid['total'] ?? 0) > 0) {
            throw new \RuntimeException(
                'Cannot enforce same-batch process-lot integrity: existing cross-batch assignments require manual reconciliation.'
            );
        }

        $this->db->query(
            'ALTER TABLE production_batch_process_lots
             MODIFY batch_id INT(11) UNSIGNED NOT NULL,
             ADD INDEX idx_process_lot_batch (batch_id)'
        );
        $this->forge->addForeignKey(
            ['production_batch_process_id', 'batch_id'],
            'production_batch_processes',
            ['id', 'batch_id'],
            'CASCADE',
            'RESTRICT',
            'fk_process_lot_process_batch'
        );
        $this->forge->addForeignKey(
            ['production_batch_lot_id', 'batch_id'],
            'production_batch_lots',
            ['id', 'batch_id'],
            'CASCADE',
            'RESTRICT',
            'fk_process_lot_lot_batch'
        );
        $this->forge->processIndexes('production_batch_process_lots');
    }

    public function down()
    {
        $duplicateLotCodes = $this->db->query(
            'SELECT COUNT(*) AS total FROM (
                SELECT batch_id, lot_code
                FROM production_batch_lots
                GROUP BY batch_id, lot_code
                HAVING COUNT(*) > 1
            ) duplicate_batch_lot_codes'
        )->getRowArray();
        if ((int) ($duplicateLotCodes['total'] ?? 0) > 0) {
            throw new \\RuntimeException(
                'Cannot restore batch/lot-code uniqueness: duplicate lot codes from different Production Orders exist in a batch.'
            );
        }

        $longProcessNames = $this->db->query(
            'SELECT COUNT(*) AS total
             FROM production_batch_processes
             WHERE CHAR_LENGTH(process_type) > 40'
        )->getRowArray();
        if ((int) ($longProcessNames['total'] ?? 0) > 0) {
            throw new \RuntimeException(
                'Cannot roll back process_type to 40 characters: longer process names already exist.'
            );
        }

        $this->forge->dropForeignKey('production_batch_process_lots', 'fk_process_lot_lot_batch');
        $this->forge->dropForeignKey('production_batch_process_lots', 'fk_process_lot_process_batch');
        $this->db->query(
            'ALTER TABLE production_batch_process_lots
             DROP INDEX idx_process_lot_batch,
             DROP COLUMN batch_id'
        );

        $this->db->query(
            'ALTER TABLE production_batch_processes
             DROP INDEX uq_production_process_id_batch'
        );
        $this->db->query(
            'ALTER TABLE production_batch_processes
             MODIFY process_type VARCHAR(40) NOT NULL'
        );
        $this->db->query(
            'ALTER TABLE production_batch_lots
             DROP INDEX uq_production_lot_id_batch'
        );

        $this->db->query(
            'ALTER TABLE production_batch_lots
             DROP INDEX idx_production_batch_lot_code,
             ADD UNIQUE KEY uq_production_batch_lot (batch_id, lot_code)'
        );
        $this->forge->dropForeignKey('production_batch_lots', 'fk_production_batch_lot_source');
        $this->db->query(
            'ALTER TABLE production_batch_lots
             DROP INDEX idx_production_batch_lot_source,
             DROP INDEX uq_production_batch_source_lot'
        );
        $this->forge->dropColumn('production_batch_lots', 'source_lot_id');

        $this->forge->dropTable('production_order_lots', true);
        $this->forge->dropTable('production_orders', true);
    }
}
