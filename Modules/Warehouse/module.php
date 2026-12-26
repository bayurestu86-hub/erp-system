<?php

/**
 * Manifest modul Warehouse: menu disusun mengikuti alur kerja harian.
 * Akses Warehouse saat ini khusus Administrator; manifest dan route harus sama.
 */
return [
    'title'   => 'Gudang',
    'icon'    => 'fas fa-warehouse',
    'group'   => 'Modul',
    'order'   => 40,
    'enabled' => true,
    'roles'   => ['admin'],
    'children' => [
        ['title' => 'Ringkasan Gudang', 'url' => 'warehouse', 'except' => ['warehouse/*']],
        [
            'title' => '1. Persediaan',
            'children' => [
                ['title' => 'Stok Kimia', 'url' => 'warehouse/chemical-stocks', 'match' => ['warehouse/chemical-warehouses/*']],
                ['title' => 'Stok Formulasi', 'url' => 'warehouse/formulation-stocks'],
                ['title' => 'Master Gudang', 'url' => 'warehouse/chemical-warehouses', 'except' => ['warehouse/chemical-warehouses/*']],
            ],
        ],
        [
            'title' => '2. Operasional Produksi',
            'children' => [
                ['title' => 'Alokasi & Issue Kimia Proses', 'url' => 'warehouse/process-chemical-allocations'],
                ['title' => 'Pemakaian Aktual', 'url' => 'warehouse/process-chemical-consumption'],
                ['title' => 'Retur & Pengajuan Loss', 'url' => 'warehouse/process-chemical-reconciliation'],
            ],
        ],
        [
            'title' => '3. Monitoring & Kontrol',
            'children' => [
                ['title' => 'Process Chemical Mass Balance', 'url' => 'warehouse/process-chemical-mass-balance'],
            ],
        ],
        [
            'title' => '4. Master Data',
            'children' => [
                ['title' => 'Master Kimia', 'url' => 'warehouse/chemicals'],
                ['title' => 'Konversi Satuan Kimia', 'url' => 'warehouse/chemicals/conversions'],
                [
                    'title' => 'Master Formulasi',
                    'children' => [
                        ['title' => 'Dyeing', 'url' => 'warehouse/dyeing-formulations'],
                        ['title' => 'Finishing', 'url' => 'warehouse/finishing-formulations'],
                    ],
                ],
            ],
        ],
    ],
];
