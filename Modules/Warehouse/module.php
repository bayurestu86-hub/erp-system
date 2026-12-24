<?php

/**
 * Manifest modul Warehouse. Dibaca oleh App\Libraries\ModuleManager
 * untuk menyusun sidebar & dashboard. Hapus 'url' dan isi 'children'
 * bila modul punya beberapa halaman.
 *
 * Opsi item menu (opsional): 'match' / 'except' berisi pola glob path,
 * untuk kasus ketika dua menu berbagi awalan URL yang sama.
 */
return [
    'title'   => 'Gudang',
    'icon'    => 'fas fa-warehouse',
    'group'   => 'Modul',
    'order'   => 40,
    'enabled' => true,
    'children' => [
        ['title' => 'Ringkasan', 'url' => 'warehouse', 'except' => ['warehouse/*']],
        [
            'title' => 'Stok',
            'children' => [
                // Landing -> redirect ke stok gudang kimia aktif; halaman stok ada di chemical-warehouses/{id}/stock
                ['title' => 'Stok Kimia', 'url' => 'warehouse/chemical-stocks', 'match' => ['warehouse/chemical-warehouses/*']],
                ['title' => 'Stok Formulasi', 'url' => 'warehouse/formulation-stocks'],
            ],
        ],
        ['title' => 'Chemical Allocation Process', 'url' => 'warehouse/process-chemical-allocations'],
        ['title' => 'Process Chemical Mass Balance', 'url' => 'warehouse/process-chemical-mass-balance'],
        ['title' => 'Actual Chemical Consumption', 'url' => 'warehouse/process-chemical-consumption'],
        ['title' => 'Chemical Return & Loss Control', 'url' => 'warehouse/process-chemical-reconciliation'],
        ['title' => 'Master Gudang', 'url' => 'warehouse/chemical-warehouses', 'except' => ['warehouse/chemical-warehouses/*']],
        ['title' => 'Master Kimia', 'url' => 'warehouse/chemicals'],
        [
            'title' => 'Master Formulasi',
            'children' => [
                ['title' => 'Dyeing', 'url' => 'warehouse/dyeing-formulations'],
                ['title' => 'Finishing', 'url' => 'warehouse/finishing-formulations'],
            ],
        ],
    ],
];
