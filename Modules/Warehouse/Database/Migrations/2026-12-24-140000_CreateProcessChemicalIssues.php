<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Immutable audit link for each physical issue from a process allocation.
 */
class CreateProcessChemicalIssues extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'production_batch_process_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'allocation_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'warehouse_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'period_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'chemical_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'movement_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'issued_quantity' => ['type' => 'DECIMAL', 'constraint' => '18,3'],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 20],
            'note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'issued_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'issued_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey('movement_id');
        $this->forge->addKey(['production_batch_process_id', 'chemical_id', 'issued_at'], false, false, 'idx_process_chemical_issues_process');
        $this->forge->addKey('allocation_id');
        $this->forge->addForeignKey('production_batch_process_id', 'production_batch_processes', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('allocation_id', 'chemical_warehouse_period_allocations', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('warehouse_id', 'chemical_warehouses', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('period_id', 'accounting_periods', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('movement_id', 'chemical_stock_movements', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('process_chemical_issues', true);

        $this->db->query(
            "CREATE TRIGGER trg_process_chemical_issues_no_update
             BEFORE UPDATE ON process_chemical_issues FOR EACH ROW
             SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Process chemical issue records are immutable'"
        );
        $this->db->query(
            "CREATE TRIGGER trg_process_chemical_issues_no_delete
             BEFORE DELETE ON process_chemical_issues FOR EACH ROW
             SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Process chemical issue records are immutable'"
        );
    }

    public function down()
    {
        if ($this->db->table('process_chemical_issues')->countAllResults() > 0) {
            throw new RuntimeException('Cannot drop process chemical issue history while issue records exist.');
        }
        $this->db->query('DROP TRIGGER IF EXISTS trg_process_chemical_issues_no_update');
        $this->db->query('DROP TRIGGER IF EXISTS trg_process_chemical_issues_no_delete');
        $this->forge->dropTable('process_chemical_issues', true);
    }
}
