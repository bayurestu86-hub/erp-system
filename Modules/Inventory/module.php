<?php

/**
 * Manifest modul Inventory. Dibaca oleh App\Libraries\ModuleManager
 * untuk menyusun sidebar & dashboard. Hapus 'url' dan isi 'children'
 * bila modul punya beberapa halaman.
 */
return [
    'title'   => 'Inventori',
    'icon'    => 'fas fa-boxes',
    'group'   => 'Modul',
    'order'   => 50,
    'enabled' => true,
    'url'     => 'inventory',

    // 'roles'    => ['admin', 'manager'],   // sembunyikan menu untuk role lain
    // 'children' => [
    //     ['title' => 'Overview',  'url' => 'inventory'],
    //     ['title' => 'Employees', 'url' => 'inventory/employees'],
    // ],
];