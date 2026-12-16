<?php

/**
 * Manifest modul Warehouse. Dibaca oleh App\Libraries\ModuleManager
 * untuk menyusun sidebar & dashboard. Hapus 'url' dan isi 'children'
 * bila modul punya beberapa halaman.
 */
return [
    'title'   => 'Gudang',
    'icon'    => 'fas fa-warehouse',
    'group'   => 'Modul',
    'order'   => 40,
    'enabled' => true,
    'children' => [
        ['title' => 'Ringkasan', 'url' => 'warehouse'],
        [
            'title' => 'Stok & Gudang',
            'children' => [
                ['title' => 'Stok Kimia', 'url' => 'warehouse/chemical-warehouses'],
                ['title' => 'Stok Formulasi', 'url' => 'warehouse/formulation-stocks'],
            ],
        ],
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