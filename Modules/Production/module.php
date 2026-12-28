<?php

/**
 * Manifest modul Production.
 * Production Order dan Process Batch dikelola Administrator/Manager (PPIC).
 */
return [
    'title'   => 'Produksi',
    'icon'    => 'fas fa-industry',
    'group'   => 'Modul',
    'order'   => 30,
    'enabled' => true,
    'roles'   => ['admin', 'manager'],
    'children' => [
        ['title' => 'Production Control', 'url' => 'production'],
        ['title' => 'Production Order', 'url' => 'production/orders'],
        ['title' => 'Process Batch', 'url' => 'production/process-batches'],
    ],
];
