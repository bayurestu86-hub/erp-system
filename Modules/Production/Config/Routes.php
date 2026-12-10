<?php

/**
 * Route modul Production. Ditemukan otomatis oleh CodeIgniter.
 * Untuk membatasi role: ['filter' => 'auth:admin,manager'].
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('production', [
    'namespace' => 'Modules\Production\Controllers',
    'filter'    => 'auth',
], static function ($routes) {
    $routes->get('/', 'Home::index');
});