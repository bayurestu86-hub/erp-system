<?php

/**
 * Manifest modul Production. Dibaca oleh App\Libraries\ModuleManager
 * untuk menyusun sidebar & dashboard. Hapus 'url' dan isi 'children'
 * bila modul punya beberapa halaman.
 */
return [
    'title'   => 'Produksi',
    'icon'    => 'fas fa-industry',
    'group'   => 'Modul',
    'order'   => 30,
    'enabled' => true,
    'url'     => 'production',

    // 'roles'    => ['admin', 'manager'],   // sembunyikan menu untuk role lain
    // 'children' => [
    //     ['title' => 'Overview',  'url' => 'production'],
    //     ['title' => 'Employees', 'url' => 'production/employees'],
    // ],
];