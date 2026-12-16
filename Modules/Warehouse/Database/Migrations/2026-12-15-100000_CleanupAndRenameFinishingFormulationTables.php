<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CleanupAndRenameFinishingFormulationTables extends Migration
{
    private const HEADERS_TABLE = 'chemical_finishing_formulation_headers';
    private const DETAILS_TABLE = 'chemical_finishing_formulation_details';
    private const ITEMS_TABLE = 'chemical_finishing_formulation_detail_items';
    private const LEGACY_TABLE = 'chemical_finishing_formulations_legacy';
    private const LEGACY_ITEMS_TABLE = 'chemical_finishing_formulation_items_legacy';
    private const LEGACY_VERSIONS_TABLE = 'chemical_finishing_formulation_versions_legacy';

    private const FINAL_HEADERS_TABLE = 'finishing_formulation_headers';
    private const FINAL_DETAILS_TABLE = 'finishing_formulation_details';
    private const FINAL_ITEMS_TABLE = 'finishing_formulation_items';

    public function up()
    {
        $this->assertMigrationDataIsComplete();

        $this->forge->dropTable(self::LEGACY_ITEMS_TABLE);
        $this->forge->dropTable(self::LEGACY_VERSIONS_TABLE);
        $this->forge->dropTable(self::LEGACY_TABLE);

        $this->forge->renameTable(self::HEADERS_TABLE, self::FINAL_HEADERS_TABLE);
        $this->forge->renameTable(self::DETAILS_TABLE, self::FINAL_DETAILS_TABLE);
        $this->forge->renameTable(self::ITEMS_TABLE, self::FINAL_ITEMS_TABLE);
    }

    public function down()
    {
        $this->forge->renameTable(self::FINAL_ITEMS_TABLE, self::ITEMS_TABLE);
        $this->forge->renameTable(self::FINAL_DETAILS_TABLE, self::DETAILS_TABLE);
        $this->forge->renameTable(self::FINAL_HEADERS_TABLE, self::HEADERS_TABLE);

        $this->createLegacyFormulationsTable();
        $this->createLegacyItemsTable();
        $this->createLegacyVersionsTable();
        $this->restoreLegacyRows();
    }

    private function assertMigrationDataIsComplete(): void
    {
        $db = $this->db;
        $legacyFormulations = (int) $db->table(self::LEGACY_TABLE)->countAllResults();
        $legacyVersionRows = $db->table(self::LEGACY_VERSIONS_TABLE)->select('snapshot_json')->get()->getResultArray();
        $legacyVersions = count($legacyVersionRows);
        $historicalItems = 0;
        foreach ($legacyVersionRows as $version) {
            $snapshot = json_decode((string) $version['snapshot_json'], true);
            if (is_array($snapshot) && is_array($snapshot['items'] ?? null)) {
                $historicalItems += count($snapshot['items']);
            }
        }
        $legacyItems = (int) $db->table(self::LEGACY_ITEMS_TABLE)->countAllResults();
        $details = (int) $db->table(self::DETAILS_TABLE)->countAllResults();
        $items = (int) $db->table(self::ITEMS_TABLE)->countAllResults();
        $orphanItems = (int) $db->query(
            'SELECT COUNT(*) AS aggregate FROM ' . self::ITEMS_TABLE . ' i
             LEFT JOIN ' . self::DETAILS_TABLE . ' d ON d.id = i.detail_version_id
             WHERE d.id IS NULL'
        )->getRow()->aggregate;
        $duplicateVersions = (int) $db->query(
            'SELECT COUNT(*) AS aggregate FROM (
                SELECT part_no, version FROM ' . self::DETAILS_TABLE . '
                GROUP BY part_no, version HAVING COUNT(*) > 1
            ) duplicates'
        )->getRow()->aggregate;

        if (
            $details !== $legacyFormulations + $legacyVersions
            || $items !== $legacyItems + $historicalItems
            || $orphanItems !== 0
            || $duplicateVersions !== 0
        ) {
            throw new RuntimeException(
                'Formulation cleanup stopped because legacy data does not match the normalized header/detail/item tables.'
            );
        }
    }

    private function createLegacyFormulationsTable(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'part_no' => ['type' => 'VARCHAR', 'constraint' => 50],
            'group_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'process_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'segment' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'application_method' => ['type' => 'VARCHAR', 'constraint' => 80],
            'note' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'active'],
            'document_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'version' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'tag' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Produksi'],
            'last_used' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey('part_no');
        $this->forge->addKey(['group_name', 'process_name']);
        $this->forge->addKey('status');
        $this->forge->createTable(self::LEGACY_TABLE);
    }

    private function createLegacyItemsTable(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'formulation_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'chemical_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'dosage' => ['type' => 'DECIMAL', 'constraint' => '18,6'],
            'dosage_unit' => ['type' => 'VARCHAR', 'constraint' => 30],
            'sequence' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addKey(['formulation_id', 'sequence']);
        $this->forge->addKey('chemical_id');
        $this->forge->addForeignKey(
            'formulation_id',
            self::LEGACY_TABLE,
            'id',
            'CASCADE',
            'RESTRICT',
            'ff_legacy_items_formula_fk'
        );
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'CASCADE', 'RESTRICT', 'ff_legacy_items_chem_fk');
        $this->forge->createTable(self::LEGACY_ITEMS_TABLE);
    }

    private function createLegacyVersionsTable(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'formulation_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'version' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'snapshot_json' => ['type' => 'LONGTEXT'],
            'changed_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addUniqueKey(['formulation_id', 'version']);
        $this->forge->addForeignKey(
            'formulation_id',
            self::LEGACY_TABLE,
            'id',
            'CASCADE',
            'RESTRICT',
            'ff_legacy_versions_formula_fk'
        );
        $this->forge->createTable(self::LEGACY_VERSIONS_TABLE);
    }

    private function restoreLegacyRows(): void
    {
        $db = $this->db;
        $details = $db->table(self::DETAILS_TABLE . ' d')
            ->select('d.*, h.group_name, h.process_name, h.segment, h.note')
            ->join(self::HEADERS_TABLE . ' h', 'h.id = d.header_id')
            ->orderBy('d.part_no', 'ASC')
            ->orderBy('d.version', 'ASC')
            ->get()
            ->getResultArray();
        $latestByPartNo = [];

        foreach ($details as $detail) {
            if (! isset($latestByPartNo[$detail['part_no']]) || (int) $detail['version'] > (int) $latestByPartNo[$detail['part_no']]['version']) {
                $latestByPartNo[$detail['part_no']] = $detail;
            }
        }

        $legacyIds = [];
        foreach ($latestByPartNo as $partNo => $detail) {
            $legacyId = (int) $detail['id'];
            $legacyIds[$partNo] = $legacyId;
            $db->table(self::LEGACY_TABLE)->insert([
                'id'                 => $legacyId,
                'part_no'            => $partNo,
                'group_name'         => $detail['group_name'],
                'process_name'       => $detail['process_name'],
                'segment'            => $detail['segment'],
                'application_method' => $detail['process_name'],
                'note'               => $detail['note'],
                'status'             => $detail['status'],
                'document_path'      => $detail['document_path'],
                'version'            => $detail['version'],
                'created_by'         => $detail['created_by'],
                'updated_by'         => $detail['updated_by'],
                'created_at'         => $detail['created_at'],
                'updated_at'         => $detail['updated_at'],
                'tag'                => $detail['tag'],
                'last_used'          => $detail['last_used'],
            ]);

            foreach ($this->itemsForDetail((int) $detail['id']) as $item) {
                $db->table(self::LEGACY_ITEMS_TABLE)->insert([
                    'formulation_id' => $legacyId,
                    'chemical_id'    => $item['chemical_id'],
                    'dosage'         => $item['dosage'],
                    'dosage_unit'    => $item['dosage_unit'],
                    'sequence'       => $item['sequence'],
                ]);
            }
        }

        foreach ($details as $detail) {
            $latest = $latestByPartNo[$detail['part_no']];
            if ((int) $detail['id'] === (int) $latest['id']) {
                continue;
            }
            $items = $this->itemsForDetail((int) $detail['id']);
            $snapshot = [
                'part_no'            => $detail['part_no'],
                'group_name'         => $detail['group_name'],
                'process_name'       => $detail['process_name'],
                'segment'            => $detail['segment'],
                'application_method' => $detail['process_name'],
                'note'               => $detail['note'],
                'status'             => $detail['status'],
                'tag'                => $detail['tag'],
                'version'            => (int) $detail['version'],
                'last_used'          => $detail['last_used'],
                'document_path'      => $detail['document_path'],
                'items'              => $items,
            ];
            $db->table(self::LEGACY_VERSIONS_TABLE)->insert([
                'formulation_id' => $legacyIds[$detail['part_no']],
                'version'        => $detail['version'],
                'snapshot_json'  => json_encode($snapshot, JSON_THROW_ON_ERROR),
                'changed_by'     => $detail['updated_by'],
                'created_at'     => $detail['updated_at'],
            ]);
        }
    }

    private function itemsForDetail(int $detailId): array
    {
        return $this->db->table(self::ITEMS_TABLE . ' i')
            ->select('i.chemical_id, c.part_no, c.trade_name, i.dosage, i.dosage_unit, i.sequence')
            ->join('chemicals c', 'c.id = i.chemical_id')
            ->where('i.detail_version_id', $detailId)
            ->orderBy('i.sequence', 'ASC')
            ->get()
            ->getResultArray();
    }
}
