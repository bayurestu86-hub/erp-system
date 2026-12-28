<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Route inti (auth + dashboard). Route modul ERP TIDAK ditulis di sini:
 * setiap modul punya file sendiri di Modules/<Nama>/Config/Routes.php
 * yang ditemukan otomatis oleh CodeIgniter.
 */
$routes->get('/', 'Auth::login');

// ---------------------------------------------------------------------
// Autentikasi
// ---------------------------------------------------------------------
$routes->group('auth', static function ($routes) {
    $routes->get('login', 'Auth::login');
    $routes->post('processLogin', 'Auth::processLogin');
    $routes->get('register', 'Auth::register');
    $routes->post('processRegister', 'Auth::processRegister');

    $routes->post('logout', 'Auth::logout');
    $routes->get('signed-out', 'Auth::signedOut');

    // Lock screen
    $routes->get('lock', 'Auth::lock');
    $routes->get('lock-screen', 'Auth::lockScreen');
    $routes->post('unlock', 'Auth::unlock');
    $routes->post('ping', 'Auth::ping', ['filter' => 'auth']);
});

// ---------------------------------------------------------------------
// Dashboard
// ---------------------------------------------------------------------
$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);

// Konfigurasi aplikasi
$routes->post('configuration/save', 'Configuration::save', ['filter' => 'auth:admin']);
