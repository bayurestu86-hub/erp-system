<?php

/**
 * Manifest modul Production. Menu transaksi dipisah agar operator dapat
 * langsung membuka Production Order atau Process Batch.
 */
return [
    'title'   => 'Produksi',
    'icon'    => 'fas fa-industry',
    'group'   => 'Modul',
    'order'   => 30,
    'enabled' => true,
    'children' => [
        ['title' => 'Production Control', 'url' => 'production'],
        ['title' => 'Production Order', 'url' => 'production/orders'],
        ['title' => 'Process Batch', 'url' => 'production/process-batches'],
    ],
];
