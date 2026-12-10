<?php

namespace Modules\Warehouse\Config;

use CodeIgniter\Config\BaseConfig;

class ChemicalWarehouse extends BaseConfig
{
    /**
     * Default expired date dalam bulan setelah tanggal transaksi/pengambilan.
     * Digunakan untuk auto-calculate expired date pada form transaksi.
     *
     * @var int
     */
    public int $defaultExpiryMonths = 10;

    /**
     * Kategori penggunaan kimia default.
     * User masih bisa menambah kategori custom saat transaksi.
     *
     * @var array<string>
     */
    public array $defaultCategories = [
        'Produksi',
        'Litbang',
    ];
}
