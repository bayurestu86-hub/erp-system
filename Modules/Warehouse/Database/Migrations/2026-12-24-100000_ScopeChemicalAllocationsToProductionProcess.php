<?php

namespace Modules\Warehouse\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Makes process ID the unique identity of new chemical allocation balances.
 * Legacy rows with NULL process IDs are deliberately retained unchanged.
 */
class ScopeChemicalAllocationsToProductionProcess extends Migration
{
    private const TABLE = 'chemical_warehouse_period_allocations';
    private const LEGACY_COLUMNS = 'warehouse_id,period_id,chemical_id,formulation_reference';
    private const PROCESS_COLUMNS = 'warehouse_id,period_id,chemical_id,production_batch_process_id';

    public function up()
    {
        $duplicates = $this->db->query(
            'SELECT COUNT(*) AS total FROM (
                SELECT warehouse_id, period_id, chemical_id, production_batch_process_id
                FROM ' . self::TABLE . '
                WHERE production_batch_process_id IS NOT NULL
                GROUP BY warehouse_id, period_id, chemical_id, production_batch_process_id
                HAVING COUNT(*) > 1
            ) duplicate_process_allocations'
        )->getRowArray();

        if ((int) ($duplicates['total'] ?? 0) > 0) {
            throw new RuntimeException(
                'Cannot change chemical allocation uniqueness: duplicate process-scoped balances require reconciliation.'
            );
        }

        $legacyIndexes = $this->indexesForColumns(self::LEGACY_COLUMNS, true);
        foreach ($legacyIndexes as $indexName) {
            $this->db->query(
                'ALTER TABLE ' . self::TABLE . ' DROP INDEX ' . $this->quoteIdentifier($indexName)
            );
        }

        $this->ensureIndex(self::LEGACY_COLUMNS, 'idx_chemical_alloc_legacy_reference', false);
        $this->ensureIndex(self::PROCESS_COLUMNS, 'uq_chemical_alloc_process', true);
    }

    public function down()
    {
        $duplicates = $this->db->query(
            'SELECT COUNT(*) AS total FROM (
                SELECT warehouse_id, period_id, chemical_id, formulation_reference
                FROM ' . self::TABLE . '
                GROUP BY warehouse_id, period_id, chemical_id, formulation_reference
                HAVING COUNT(*) > 1
            ) duplicate_legacy_allocations'
        )->getRowArray();

        if ((int) ($duplicates['total'] ?? 0) > 0) {
            throw new RuntimeException(
                'Cannot restore legacy allocation uniqueness: multiple process allocations now share a formulation reference.'
            );
        }

        foreach ($this->indexesForColumns(self::LEGACY_COLUMNS, false) as $indexName) {
            if ($indexName === 'idx_chemical_alloc_legacy_reference') {
                $this->db->query(
                    'ALTER TABLE ' . self::TABLE . ' DROP INDEX ' . $this->quoteIdentifier($indexName)
                );
            }
        }
        $this->ensureIndex(self::LEGACY_COLUMNS, 'uq_chemical_alloc_formulation_reference', true);
    }

    /**
     * Find indexes whose ordered columns match exactly, optionally unique-only.
     */
    private function indexesForColumns(string $columns, bool $uniqueOnly): array
    {
        $rows = $this->db->query(
            'SELECT INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR \,\') AS indexed_columns,
                    MAX(NON_UNIQUE) AS non_unique
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND INDEX_NAME <> \'PRIMARY\'
             GROUP BY INDEX_NAME',
            [self::TABLE]
        )->getResultArray();

        $matches = [];
        foreach ($rows as $row) {
            if ($row['indexed_columns'] !== $columns) {
                continue;
            }
            if ($uniqueOnly && (int) $row['non_unique'] !== 0) {
                continue;
            }
            if (! $uniqueOnly && (int) $row['non_unique'] !== 1) {
                continue;
            }
            $matches[] = $row['INDEX_NAME'];
        }

        return $matches;
    }

    private function ensureIndex(string $columns, string $name, bool $unique): void
    {
        $existing = $this->indexesForColumns($columns, $unique);
        if ($existing !== []) {
            return;
        }

        $columnSql = implode(', ', array_map(
            fn (string $column): string => $this->quoteIdentifier($column),
            explode(',', $columns)
        ));
        $uniqueSql = $unique ? 'UNIQUE ' : '';
        $this->db->query(
            'ALTER TABLE ' . self::TABLE . ' ADD ' . $uniqueSql . 'INDEX '
            . $this->quoteIdentifier($name) . ' (' . $columnSql . ')'
        );
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
