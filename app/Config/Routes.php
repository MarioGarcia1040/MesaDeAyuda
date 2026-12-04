<?php
/*
 * Autor: Mario García - mariogarcia1040@gmail.com
 * Descripción: Rutas de la aplicación.
 * 29-Septiembre-2026 | 18-Noviembre-2026
 * 
 */

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

service('auth')->routes($routes);

$routes->get('/', 'Home::index');

$routes->group('', ['filter' => ['session', 'group:admin,user']], function ($routes) {
    $routes->get('dashboard', 'DashboardController::index', ['as' => 'dashboard']);
    $routes->get('profile', 'ProfileController::index', ['as' => 'profile']);
});

$routes->group('profile', ['filter' => ['session', 'group:admin,user']], function ($routes) {
    $routes->post('update-password', 'ProfileController::changePassword');
    $routes->post('update-email', 'ProfileController::updateEmail');
    $routes->post('update-profile', 'ProfileController::updateProfile');
    $routes->get('avatar/(:segment)/(:segment)', 'ProfileController::avatar/$1/$2');    
});

$routes->group('tickets', ['filter' => ['session', 'group:admin,user']], function ($routes) {
    $routes->get('my-tickets', 'TicketsController::myTickets', ['as' => 'tickets.my-tickets']);
    $routes->get('all', 'TicketsController::all', ['as' => 'tickets.all']);
    $routes->get('assigned', 'TicketsController::assigned', ['as' => 'tickets.assigned']);
    $routes->post('create', 'TicketsController::create', ['as' => 'tickets.create']);
});

$routes->group('users', ['filter' => ['session', 'group:admin,user']], function ($routes) {
    $routes->get('', 'UsersController::index', ['as' => 'users']);
    $routes->post('add', 'UsersController::add', ['as' => 'users.add']);
    $routes->get('edit/(:num)', 'UsersController::editUser/$1', ['as' => 'users.edit-user']);
});
