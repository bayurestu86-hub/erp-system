<?php

/**
 * Manifest modul HRM. Dibaca oleh App\Libraries\ModuleManager
 * untuk menyusun sidebar & dashboard. Hapus 'url' dan isi 'children'
 * bila modul punya beberapa halaman.
 */
return [
    'title'   => 'SDM (HRM)',
    'icon'    => 'fas fa-id-badge',
    'group'   => 'Modul',
    'order'   => 20,
    'enabled' => true,
    'url'     => 'hrm',

    // 'roles'    => ['admin', 'manager'],   // sembunyikan menu untuk role lain
    // 'children' => [
    //     ['title' => 'Overview',  'url' => 'hrm'],
    //     ['title' => 'Employees', 'url' => 'hrm/employees'],
    // ],
];