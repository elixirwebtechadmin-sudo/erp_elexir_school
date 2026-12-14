<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', static fn () => redirect()->to(site_url('super-admin')));

// Sign in (platform team)
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');

// Super admin panel. Every module checks the role's "view" permission;
// create / edit / delete are checked inside the controllers.
$routes->group('super-admin', ['namespace' => 'App\Controllers\SuperAdmin', 'filter' => 'saauth'], static function ($routes) {
    $routes->get('/', 'Dashboard::index', ['filter' => 'saauth:overview']);

    $routes->group('schools', ['filter' => 'saauth:schools'], static function ($routes) {
        $routes->get('/', 'Schools::index');
        $routes->get('new', 'Schools::new');
        $routes->post('/', 'Schools::create');
        $routes->get('quote', 'Schools::quote');                    // JSON billing preview for the form
        $routes->get('(:num)', 'Schools::show/$1');
        $routes->get('(:num)/edit', 'Schools::edit/$1');
        $routes->post('(:num)', 'Schools::update/$1');
        $routes->post('(:num)/status', 'Schools::status/$1');
        $routes->post('(:num)/modules', 'Schools::modules/$1');
        $routes->post('(:num)/generate', 'Schools::generate/$1');
    });

    $routes->group('sessions', ['filter' => 'saauth:sessions'], static function ($routes) {
        $routes->get('/', 'Sessions::index');
        $routes->post('/', 'Sessions::create');
        $routes->post('(:num)/current', 'Sessions::makeCurrent/$1');
        $routes->post('(:num)/delete', 'Sessions::delete/$1');
    });

    $routes->group('receipts', ['filter' => 'saauth:receipts'], static function ($routes) {
        $routes->get('/', 'Receipts::index');
        $routes->post('generate', 'Receipts::generate');
        $routes->post('pay-bulk', 'Receipts::payBulk');
        $routes->get('(:num)', 'Receipts::show/$1');
        $routes->post('(:num)/pay', 'Receipts::pay/$1');
        $routes->post('(:num)/unpay', 'Receipts::unpay/$1');
    });

    $routes->group('students', ['filter' => 'saauth:students'], static function ($routes) {
        $routes->get('/', 'Students::index');
        $routes->get('(:num)', 'Students::show/$1');
    });

    $routes->group('packages', ['filter' => 'saauth:packages'], static function ($routes) {
        $routes->get('/', 'Packages::index');
        $routes->get('new', 'Packages::new');
        $routes->post('/', 'Packages::create');
        $routes->get('(:num)/edit', 'Packages::edit/$1');
        $routes->post('(:num)', 'Packages::update/$1');
        $routes->post('(:num)/toggle', 'Packages::toggle/$1');
    });

    $routes->group('leads', ['filter' => 'saauth:leads'], static function ($routes) {
        $routes->get('/', 'Leads::index');
        $routes->post('/', 'Leads::create');
        $routes->get('(:num)', 'Leads::show/$1');
        $routes->post('(:num)', 'Leads::update/$1');
        $routes->post('(:num)/stage', 'Leads::stage/$1');
        $routes->post('(:num)/note', 'Leads::note/$1');
        $routes->post('(:num)/delete', 'Leads::delete/$1');
    });

    $routes->group('modules', ['filter' => 'saauth:modules'], static function ($routes) {
        $routes->get('/', 'Modules::index');
        $routes->post('/', 'Modules::create');
        $routes->post('mode', 'Modules::mode');
        $routes->post('(:num)/delete', 'Modules::delete/$1');
    });

    $routes->group('users', ['filter' => 'saauth:users'], static function ($routes) {
        $routes->get('/', 'Users::index');
        $routes->post('/', 'Users::create');
        $routes->post('(:num)', 'Users::update/$1');
        $routes->post('(:num)/status', 'Users::status/$1');
        $routes->post('roles/(:num)', 'Users::permissions/$1');
    });
});
