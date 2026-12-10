<?php

/**
 * Manifest modul Manajemen Pengguna.
 * Dibaca oleh App\Libraries\ModuleManager untuk menyusun sidebar & dashboard.
 */
return [
    'title'   => 'Pengguna',
    'icon'    => 'fas fa-users',
    'group'   => 'Administrasi',
    'order'   => 900,
    'enabled' => true,
    'url'     => 'user',
    'roles'   => ['admin'], // menu hanya tampil untuk admin (akses dikunci di Config/Routes.php)
];
