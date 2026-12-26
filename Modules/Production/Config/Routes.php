<?php

/**
 * Route modul Production.
 * Production Order dan Process Batch merupakan fungsi perencanaan PPIC.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('production', [
    'namespace' => 'Modules\\Production\\Controllers',
    'filter'    => 'auth:admin,manager',
], static function ($routes) {
    $routes->get('/', 'Home::index');

    // Production Order dan canonical Fabric Lot.
    $routes->get('orders', 'ProductionOrders::index');
    $routes->post('orders/store', 'ProductionOrders::store');
    $routes->get('orders/(:num)/lots', 'ProductionOrders::lots/$1');

    // Process Batch: multi-order Fabric Lot grouping with exact formulation version.
    $routes->get('process-batches', 'ProcessBatches::index');
    $routes->post('process-batches/store', 'ProcessBatches::store');
});
