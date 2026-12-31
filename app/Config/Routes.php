<?php
/*
 * Autor: Mario García - mariogarcia1040@gmail.com
 * Descripción: Rutas de la aplicación.
 * 29-Septiembre-2026 | 31-Diciembre-2026
 * 
 */

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

service('auth')->routes($routes);

$routes->get('/', 'Home::index');

$routes->group('', ['filter' => 'session'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index', ['as' => 'dashboard']);
});

$routes->group('profile', ['filter' => 'session'], static function ($routes) {
    $routes->get('', 'ProfileController::index', ['as' => 'profile']);
    $routes->post('update-password', 'ProfileController::changePassword');
    $routes->post('update-email', 'ProfileController::updateEmail');
    $routes->post('update-profile', 'ProfileController::updateProfile');
    $routes->get('avatar/(:segment)/(:segment)', 'ProfileController::avatar/$1/$2');
});

$routes->group('tickets', static function ($routes) {
    $routes->get('my-tickets', 'TicketsController::myTickets', ['as' => 'tickets.my-tickets', 'filter' => ['session', 'permission:tickets.own']]);
    $routes->get('all', 'TicketsController::all', ['as' => 'tickets.all', 'filter' => ['session', 'permission:tickets.view-all']]);
    $routes->get('assigned', 'TicketsController::assigned', ['as' => 'tickets.assigned', 'filter' => ['session', 'permission:tickets.assigned']]);
    $routes->post('create', 'TicketsController::create', ['as' => 'tickets.create', 'filter' => ['session', 'permission:tickets.create']]);
    $routes->post('assign', 'TicketsController::assign', ['as' => 'tickets.assign', 'filter' => ['session', 'permission:tickets.assign']]);
    $routes->get('all/(:segment)', 'TicketsController::all/$1', ['filter' => ['session', 'permission:tickets.view-all']]);
    $routes->get('assigned/(:segment)', 'TicketsController::assigned/$1', ['filter' => ['session', 'permission:tickets.assigned']]);
    $routes->get('my-tickets/(:segment)', 'TicketsController::myTickets/$1', ['filter' => ['session', 'permission:tickets.own']]);
});

$routes->group('users', static function ($routes) {
    $routes->get('', 'UsersController::index', ['as' => 'users', 'filter' => ['session', 'permission:users.list']]);
    $routes->post('add', 'UsersController::add', ['as' => 'users.add', 'filter' => ['session', 'permission:users.create']]);
    $routes->post('delete', 'UsersController::delete', ['as' => 'users.delete', 'filter' => ['session', 'permission:users.delete']]);
    $routes->post('ban', 'UsersController::ban', ['as' => 'users.ban', 'filter' => ['session', 'permission:users.ban']]);
    $routes->post('unban', 'UsersController::unban', ['as' => 'users.unban', 'filter' => ['session', 'permission:users.unban']]);
    $routes->get('detail/(:num)', 'UsersController::detailUser/$1', ['as' => 'users.detail-user', 'filter' => ['session', 'permission:users.edit']]);
    $routes->post('update-password', 'UsersController::updatePassword', ['as' => 'users.update-password', 'filter' => ['session', 'permission:users.edit']]);
    $routes->post('update-email', 'UsersController::updateEmail', ['as' => 'users.update-email', 'filter' => ['session', 'permission:users.edit']]);
    $routes->post('update-profile', 'UsersController::updateUserProfile', ['as' => 'users.update-profile', 'filter' => ['session', 'permission:users.edit']]);
});
