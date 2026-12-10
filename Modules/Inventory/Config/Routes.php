<?php

/**
 * Route modul Inventory. Ditemukan otomatis oleh CodeIgniter.
 * Untuk membatasi role: ['filter' => 'auth:admin,manager'].
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('inventory', [
    'namespace' => 'Modules\Inventory\Controllers',
    'filter'    => 'auth',
], static function ($routes) {
    $routes->get('/', 'Home::index');
});