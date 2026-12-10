<?php

return [
    'title'    => 'Akuntansi',
    'icon'     => 'fas fa-calculator',
    'group'    => 'Modul',
    'order'    => 50,
    'enabled'  => true,
    'roles'    => ['admin'],
    'children' => [
        ['title' => 'Periode Akuntansi', 'url' => 'accounting/periods'],
    ],
];
