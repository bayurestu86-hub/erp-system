<?php

/**
 * Route modul HRM. Ditemukan otomatis oleh CodeIgniter.
 * Untuk membatasi role: ['filter' => 'auth:admin,manager'].
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('hrm', [
    'namespace' => 'Modules\HRM\Controllers',
    'filter'    => 'auth',
], static function ($routes) {
    $routes->get('/', 'Home::index');
});