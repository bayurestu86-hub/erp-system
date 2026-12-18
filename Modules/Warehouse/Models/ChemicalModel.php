<?php

namespace Modules\Warehouse\Models;

use CodeIgniter\Model;

class ChemicalModel extends Model
{
    protected $table            = 'chemicals';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = ['part_no', 'trade_name', 'usage_tags', 'supplier', 'is_tracked'];
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    /**
     * Unique supplier suggestions, without restricting users from entering a new name.
     *
     * @return list<string>
     */
    public function distinctSuppliers(): array
    {
        $rows = $this->builder()
            ->select('supplier')
            ->distinct()
            ->where('supplier !=', '')
            ->orderBy('supplier', 'ASC')
            ->get()
            ->getResultArray();

        return array_values(array_map(
            static fn (array $row): string => (string) $row['supplier'],
            $rows
        ));
    }

    /**
     * Unique usage tags already used in chemical records.
     *
     * @return list<string>
     */
    public function distinctUsageTags(): array
    {
        $rows = $this->builder()
            ->select('usage_tags')
            ->distinct()
            ->where('usage_tags !=', '')
            ->get()
            ->getResultArray();
        $tags = [];

        foreach ($rows as $row) {
            foreach (explode(',', (string) $row['usage_tags']) as $tag) {
                $tag = trim($tag);
                if ($tag !== '') {
                    $tags[mb_strtolower($tag)] = $tag;
                }
            }
        }

        ksort($tags, SORT_NATURAL | SORT_FLAG_CASE);

        return array_values($tags);
    }
}
