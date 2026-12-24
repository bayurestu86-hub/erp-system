<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Immutable calculation runs and line-level snapshots for process requirements.
 * Snapshot rows are append-only; no update/delete workflow is provided.
 */
class CreateProcessChemicalRequirementSnapshots extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'run_code' => ['type' => 'VARCHAR', 'constraint' => 60],
            'production_batch_process_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'formulation_detail_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'basis_mode' => ['type' => 'VARCHAR', 'constraint' => 12],
            'calculation_status' => ['type' => 'VARCHAR', 'constraint' => 24],
            'line_count' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'calculated_line_count' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'blocked_line_count' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'basis_snapshot_json' => ['type' => 'LONGTEXT'],
            'process_snapshot_json' => ['type' => 'LONGTEXT'],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey('run_code', 'uq_process_requirement_run_code');
        $this->forge->addKey(['production_batch_process_id', 'created_at'], false, false, 'idx_process_requirement_run_history');
        $this->forge->addForeignKey('production_batch_process_id', 'production_batch_processes', 'id', 'RESTRICT', 'RESTRICT', 'fk_requirement_run_process');
        $this->forge->addForeignKey('formulation_detail_id', 'finishing_formulation_details', 'id', 'RESTRICT', 'RESTRICT', 'fk_requirement_run_formulation');
        $this->forge->createTable('process_chemical_requirement_runs', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'run_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'formulation_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'chemical_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'dosage' => ['type' => 'DECIMAL', 'constraint' => '18,6', 'null' => true],
            'dosage_unit' => ['type' => 'VARCHAR', 'constraint' => 30],
            'calculation_method' => ['type' => 'VARCHAR', 'constraint' => 40],
            'result_quantity' => ['type' => 'DECIMAL', 'constraint' => '20,6', 'null' => true],
            'result_unit' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'line_status' => ['type' => 'VARCHAR', 'constraint' => 30],
            'validation_note' => ['type' => 'TEXT', 'null' => true],
            'line_snapshot_json' => ['type' => 'LONGTEXT'],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addKey(['run_id', 'id'], false, false, 'idx_requirement_run_lines');
        $this->forge->addKey('chemical_id', false, false, 'idx_requirement_line_chemical');
        $this->forge->addForeignKey('run_id', 'process_chemical_requirement_runs', 'id', 'RESTRICT', 'RESTRICT', 'fk_requirement_line_run');
        $this->forge->addForeignKey('formulation_item_id', 'finishing_formulation_items', 'id', 'SET NULL', 'RESTRICT', 'fk_requirement_line_formulation_item');
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'SET NULL', 'RESTRICT', 'fk_requirement_line_chemical');
        $this->forge->createTable('process_chemical_requirement_run_lines', true);

        // Database-level guards: historical runs and lines cannot be edited or deleted.
        $this->db->query("CREATE TRIGGER trg_requirement_runs_no_update BEFORE UPDATE ON process_chemical_requirement_runs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Requirement snapshots are immutable'");
        $this->db->query("CREATE TRIGGER trg_requirement_runs_no_delete BEFORE DELETE ON process_chemical_requirement_runs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Requirement snapshots are immutable'");
        $this->db->query("CREATE TRIGGER trg_requirement_lines_no_update BEFORE UPDATE ON process_chemical_requirement_run_lines FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Requirement snapshot lines are immutable'");
        $this->db->query("CREATE TRIGGER trg_requirement_lines_no_delete BEFORE DELETE ON process_chemical_requirement_run_lines FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Requirement snapshot lines are immutable'");
    }

    public function down()
    {
        $runs = $this->db->table('process_chemical_requirement_runs')->countAllResults();
        if ($runs > 0) {
            throw new RuntimeException('Cannot drop immutable requirement history while snapshots exist. Archive/export and explicitly purge history first.');
        }
        $this->db->query('DROP TRIGGER IF EXISTS trg_requirement_lines_no_delete');
        $this->db->query('DROP TRIGGER IF EXISTS trg_requirement_lines_no_update');
        $this->db->query('DROP TRIGGER IF EXISTS trg_requirement_runs_no_delete');
        $this->db->query('DROP TRIGGER IF EXISTS trg_requirement_runs_no_update');
        $this->forge->dropTable('process_chemical_requirement_run_lines', true);
        $this->forge->dropTable('process_chemical_requirement_runs', true);
    }
}
