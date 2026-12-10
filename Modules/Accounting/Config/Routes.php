<?php

$routes->group('accounting', [
    'namespace' => 'Modules\Accounting\Controllers',
    'filter'    => 'auth:admin',
], static function ($routes) {
    $routes->get('periods', 'AccountingPeriods::index');
    $routes->post('periods/datatable', 'AccountingPeriods::datatable');
    $routes->post('periods/store', 'AccountingPeriods::store');
    $routes->post('periods/update/(:num)', 'AccountingPeriods::update/$1');
    $routes->post('periods/delete/(:num)', 'AccountingPeriods::delete/$1');
});

$routes->get('accounting-periods', static fn () => redirect()->to('/accounting/periods'), ['filter' => 'auth:admin']);
