<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class RestructureFinishingFormulations extends Migration
{
    private const LEGACY_TABLE = 'chemical_finishing_formulations';
    private const LEGACY_ITEMS_TABLE = 'chemical_finishing_formulation_items';
    private const LEGACY_VERSIONS_TABLE = 'chemical_finishing_formulation_versions';
    private const HEADERS_TABLE = 'chemical_finishing_formulation_headers';
    private const DETAILS_TABLE = 'chemical_finishing_formulation_details';
    private const ITEMS_TABLE = 'chemical_finishing_formulation_detail_items';

    public function up()
    {
        $this->createHeadersTable();
        $this->createDetailsTable();
        $this->createItemsTable();
        $this->migrateLegacyFormulations();

        $this->forge->renameTable(self::LEGACY_ITEMS_TABLE, self::LEGACY_ITEMS_TABLE . '_legacy');
        $this->forge->renameTable(self::LEGACY_VERSIONS_TABLE, self::LEGACY_VERSIONS_TABLE . '_legacy');
        $this->forge->renameTable(self::LEGACY_TABLE, self::LEGACY_TABLE . '_legacy');
    }

    public function down()
    {
        $this->forge->dropTable(self::ITEMS_TABLE, true);
        $this->forge->dropTable(self::DETAILS_TABLE, true);
        $this->forge->dropTable(self::HEADERS_TABLE, true);

        $this->forge->renameTable(self::LEGACY_TABLE . '_legacy', self::LEGACY_TABLE);
        $this->forge->renameTable(self::LEGACY_VERSIONS_TABLE . '_legacy', self::LEGACY_VERSIONS_TABLE);
        $this->forge->renameTable(self::LEGACY_ITEMS_TABLE . '_legacy', self::LEGACY_ITEMS_TABLE);
    }

    private function createHeadersTable(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'group_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'process_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'segment' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => '',
            ],
            'note' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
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
        $this->forge->addKey(['group_name', 'process_name', 'segment']);
        $this->forge->createTable(self::HEADERS_TABLE, true);
    }

    private function createDetailsTable(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'header_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'part_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'version' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 1,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'default'    => 'active',
            ],
            'document_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'tag' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'Produksi',
            ],
            'last_used' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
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
        $this->forge->addUniqueKey(['part_no', 'version']);
        $this->forge->addKey(['header_id', 'part_no', 'version']);
        $this->forge->addForeignKey('header_id', self::HEADERS_TABLE, 'id', 'CASCADE', 'RESTRICT', 'ff_detail_header_fk');
        $this->forge->createTable(self::DETAILS_TABLE, true);
    }

    private function createItemsTable(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'detail_version_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'chemical_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'dosage' => [
                'type'       => 'DECIMAL',
                'constraint' => '18,6',
            ],
            'dosage_unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'sequence' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 1,
            ],
        ]);
        $this->forge->addKey('id', false, true);
        $this->forge->addKey(['detail_version_id', 'sequence']);
        $this->forge->addKey('chemical_id');
        $this->forge->addForeignKey('detail_version_id', self::DETAILS_TABLE, 'id', 'CASCADE', 'RESTRICT', 'ff_item_detail_fk');
        $this->forge->addForeignKey('chemical_id', 'chemicals', 'id', 'CASCADE', 'RESTRICT', 'ff_item_chemical_fk');
        $this->forge->createTable(self::ITEMS_TABLE, true);
    }

    private function migrateLegacyFormulations(): void
    {
        $db = $this->db;
        $now = date('Y-m-d H:i:s');
        $formulations = $db->table(self::LEGACY_TABLE)->orderBy('id', 'ASC')->get()->getResultArray();
        $legacyVersions = $db->table(self::LEGACY_VERSIONS_TABLE)->orderBy('id', 'ASC')->get()->getResultArray();
        $headers = [];

        foreach ($formulations as $formulation) {
            $header = $this->legacyHeader($formulation);
            $headers[$this->headerKey($header)] = $this->findOrCreateHeader($header, $now);
        }

        foreach ($legacyVersions as $legacyVersion) {
            $snapshot = json_decode((string) $legacyVersion['snapshot_json'], true);
            if (! is_array($snapshot)) {
                continue;
            }
            $header = $this->legacyHeader($snapshot);
            $headers[$this->headerKey($header)] = $this->findOrCreateHeader($header, $now);
        }

        $detailIds = [];
        foreach ($formulations as $formulation) {
            $header = $this->legacyHeader($formulation);
            $detail = [
                'id'            => (int) $formulation['id'],
                'header_id'     => $headers[$this->headerKey($header)],
                'part_no'       => $formulation['part_no'],
                'version'       => max(1, (int) $formulation['version']),
                'status'        => $formulation['status'],
                'document_path' => $formulation['document_path'],
                'tag'           => $formulation['tag'] ?? 'Produksi',
                'last_used'     => $formulation['last_used'] ?? null,
                'created_by'    => $formulation['created_by'],
                'updated_by'    => $formulation['updated_by'],
                'created_at'    => $formulation['created_at'] ?? $now,
                'updated_at'    => $formulation['updated_at'] ?? $now,
            ];
            $db->table(self::DETAILS_TABLE)->insert($detail);
            $detailIds[(int) $formulation['id'] . ':' . (int) $formulation['version']] = (int) $formulation['id'];
        }

        foreach ($legacyVersions as $legacyVersion) {
            $snapshot = json_decode((string) $legacyVersion['snapshot_json'], true);
            if (! is_array($snapshot)) {
                continue;
            }
            $legacyFormulation = $this->findLegacyFormulation($formulations, (int) $legacyVersion['formulation_id']);
            if ($legacyFormulation === null) {
                continue;
            }
            $header = $this->legacyHeader($snapshot);
            $version = max(1, (int) $legacyVersion['version']);
            $db->table(self::DETAILS_TABLE)->insert([
                'header_id'     => $headers[$this->headerKey($header)],
                'part_no'       => $snapshot['part_no'] ?? $legacyFormulation['part_no'],
                'version'       => $version,
                'status'        => $snapshot['status'] ?? 'active',
                'document_path' => $snapshot['document_path'] ?? null,
                'tag'           => $snapshot['tag'] ?? 'Produksi',
                'last_used'     => $snapshot['last_used'] ?? null,
                'created_by'    => $legacyVersion['changed_by'] ?? null,
                'updated_by'    => $legacyVersion['changed_by'] ?? null,
                'created_at'    => $legacyVersion['created_at'] ?? $now,
                'updated_at'    => $legacyVersion['created_at'] ?? $now,
            ]);
            $detailIds[(int) $legacyVersion['formulation_id'] . ':' . $version] = (int) $db->insertID();
        }

        $items = $db->table(self::LEGACY_ITEMS_TABLE)->orderBy('id', 'ASC')->get()->getResultArray();
        foreach ($items as $item) {
            $legacyFormulation = $this->findLegacyFormulation($formulations, (int) $item['formulation_id']);
            if ($legacyFormulation === null) {
                continue;
            }
            $versionKey = (int) $legacyFormulation['id'] . ':' . max(1, (int) $legacyFormulation['version']);
            $detailVersionId = $detailIds[$versionKey] ?? null;
            if ($detailVersionId === null) {
                throw new RuntimeException('Unable to map legacy formulation item to a detail version.');
            }
            $this->copyItem($item, $detailVersionId);
        }

        foreach ($legacyVersions as $legacyVersion) {
            $snapshot = json_decode((string) $legacyVersion['snapshot_json'], true);
            if (! is_array($snapshot) || ! is_array($snapshot['items'] ?? null)) {
                continue;
            }
            $versionKey = (int) $legacyVersion['formulation_id'] . ':' . max(1, (int) $legacyVersion['version']);
            $detailVersionId = $detailIds[$versionKey] ?? null;
            if ($detailVersionId === null) {
                continue;
            }
            foreach ($snapshot['items'] as $item) {
                if (! is_array($item) || ! isset($item['chemical_id'])) {
                    continue;
                }
                $this->copyItem($item, $detailVersionId);
            }
        }
    }

    private function findOrCreateHeader(array $header, string $now): int
    {
        $builder = $this->db->table(self::HEADERS_TABLE)
            ->where('group_name', $header['group_name'])
            ->where('process_name', $header['process_name'])
            ->where('segment', $header['segment'])
            ->where('note', $header['note']);
        $existing = $builder->get()->getRowArray();
        if ($existing !== null) {
            return (int) $existing['id'];
        }

        $this->db->table(self::HEADERS_TABLE)->insert($header + [
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private function legacyHeader(array $source): array
    {
        return [
            'group_name'   => (string) ($source['group_name'] ?? ''),
            'process_name' => (string) ($source['process_name'] ?? $source['application_method'] ?? ''),
            'segment'      => (string) ($source['segment'] ?? ''),
            'note'         => (string) ($source['note'] ?? ''),
        ];
    }

    private function headerKey(array $header): string
    {
        return json_encode(array_values($header), JSON_THROW_ON_ERROR);
    }

    private function findLegacyFormulation(array $formulations, int $id): ?array
    {
        foreach ($formulations as $formulation) {
            if ((int) $formulation['id'] === $id) {
                return $formulation;
            }
        }

        return null;
    }

    private function copyItem(array $item, int $detailVersionId): void
    {
        $this->db->table(self::ITEMS_TABLE)->insert([
            'detail_version_id' => $detailVersionId,
            'chemical_id'       => (int) $item['chemical_id'],
            'dosage'            => $item['dosage'],
            'dosage_unit'       => $item['dosage_unit'],
            'sequence'          => max(1, (int) ($item['sequence'] ?? 1)),
        ]);
    }
}
