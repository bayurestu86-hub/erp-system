<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CreateProcessChemicalConsumptions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'issue_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'production_batch_process_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'consumed_quantity' => ['type' => 'DECIMAL', 'constraint' => '18,3'],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 20],
            'note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'recorded_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'consumed_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addKey(['issue_id', 'consumed_at'], false, false, 'idx_process_chemical_consumptions_issue');
        $this->forge->addKey(['production_batch_process_id', 'consumed_at'], false, false, 'idx_process_chemical_consumptions_process');
        $this->forge->addForeignKey('issue_id', 'process_chemical_issues', 'id', 'RESTRICT', 'RESTRICT', 'fk_pcc_issue');
        $this->forge->addForeignKey('production_batch_process_id', 'production_batch_processes', 'id', 'RESTRICT', 'RESTRICT', 'fk_pcc_process');
        $this->forge->createTable('process_chemical_consumptions', true);

        $this->db->query(
            "CREATE TRIGGER trg_process_chemical_consumptions_no_update
             BEFORE UPDATE ON process_chemical_consumptions FOR EACH ROW
             SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Process chemical consumption records are immutable'"
        );
        $this->db->query(
            "CREATE TRIGGER trg_process_chemical_consumptions_no_delete
             BEFORE DELETE ON process_chemical_consumptions FOR EACH ROW
             SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Process chemical consumption records are immutable'"
        );
    }

    public function down()
    {
        if ($this->db->table('process_chemical_consumptions')->countAllResults() > 0) {
            throw new RuntimeException('Cannot drop process chemical consumption history while records exist.');
        }
        $this->db->query('DROP TRIGGER IF EXISTS trg_process_chemical_consumptions_no_update');
        $this->db->query('DROP TRIGGER IF EXISTS trg_process_chemical_consumptions_no_delete');
        $this->forge->dropTable('process_chemical_consumptions', true);
    }
}
