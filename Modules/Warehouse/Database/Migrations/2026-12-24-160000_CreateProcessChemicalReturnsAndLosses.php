<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CreateProcessChemicalReturnsAndLosses extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'issue_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'production_batch_process_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'movement_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'returned_quantity' => ['type' => 'DECIMAL', 'constraint' => '18,3'],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 20],
            'note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'recorded_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'returned_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey('movement_id');
        $this->forge->addKey(['issue_id', 'returned_at']);
        $this->forge->addForeignKey('issue_id', 'process_chemical_issues', 'id', 'RESTRICT', 'RESTRICT', 'fk_pcrr_issue');
        $this->forge->addForeignKey('production_batch_process_id', 'production_batch_processes', 'id', 'RESTRICT', 'RESTRICT', 'fk_pcrr_process');
        $this->forge->addForeignKey('movement_id', 'chemical_stock_movements', 'id', 'RESTRICT', 'RESTRICT', 'fk_pcr_movement');
        $this->forge->createTable('process_chemical_returns', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'issue_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'production_batch_process_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'requested_quantity' => ['type' => 'DECIMAL', 'constraint' => '18,3'],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 20],
            'reason' => ['type' => 'VARCHAR', 'constraint' => 500],
            'requested_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'requested_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addKey(['issue_id', 'requested_at']);
        $this->forge->addForeignKey('issue_id', 'process_chemical_issues', 'id', 'RESTRICT', 'RESTRICT', 'fk_pclr_issue');
        $this->forge->addForeignKey('production_batch_process_id', 'production_batch_processes', 'id', 'RESTRICT', 'RESTRICT', 'fk_pclr_process');
        $this->forge->createTable('process_chemical_loss_requests', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'loss_request_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'decision' => ['type' => 'VARCHAR', 'constraint' => 10],
            'decision_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'decided_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'decided_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey('loss_request_id');
        $this->forge->addForeignKey('loss_request_id', 'process_chemical_loss_requests', 'id', 'RESTRICT', 'RESTRICT', 'fk_pcld_request');
        $this->forge->createTable('process_chemical_loss_decisions', true);

        foreach ([
            'process_chemical_returns' => 'return',
            'process_chemical_loss_requests' => 'loss request',
            'process_chemical_loss_decisions' => 'loss decision',
        ] as $table => $label) {
            $safe = str_replace('process_chemical_', 'pcr_', $table);
            $this->db->query("CREATE TRIGGER trg_{$safe}_no_update BEFORE UPDATE ON {$table} FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$label} records are immutable'");
            $this->db->query("CREATE TRIGGER trg_{$safe}_no_delete BEFORE DELETE ON {$table} FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$label} records are immutable'");
        }
    }

    public function down()
    {
        foreach (['process_chemical_returns', 'process_chemical_loss_requests', 'process_chemical_loss_decisions'] as $table) {
            if ($this->db->table($table)->countAllResults() > 0) {
                throw new RuntimeException('Cannot drop process chemical return/loss history while records exist.');
            }
        }
        foreach ([
            'pcr_loss_decisions' => 'process_chemical_loss_decisions',
            'pcr_loss_requests' => 'process_chemical_loss_requests',
            'pcr_returns' => 'process_chemical_returns',
        ] as $trigger => $table) {
            $this->db->query("DROP TRIGGER IF EXISTS trg_{$trigger}_no_update");
            $this->db->query("DROP TRIGGER IF EXISTS trg_{$trigger}_no_delete");
            $this->forge->dropTable($table, true);
        }
    }
}
