<?php

/**
 * Route modul User. File ini ditemukan otomatis oleh CodeIgniter
 * (variabel $routes sudah tersedia).
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('user', [
    'namespace' => 'Modules\User\Controllers',
    'filter'    => 'auth:admin', // hanya role admin
], static function ($routes) {
    $routes->get('/', 'User::index');
    $routes->post('datatable', 'User::datatable');
    $routes->get('create', 'User::create');
    $routes->post('store', 'User::store');
    $routes->get('edit/(:num)', 'User::edit/$1');
    $routes->post('update/(:num)', 'User::update/$1');
    $routes->post('delete/(:num)', 'User::delete/$1');
});
