<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attempt');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

$routes->get('register', 'RegistrationController::index');
$routes->post('register', 'RegistrationController::create');

$routes->get('invite/(:segment)', 'InviteController::show/$1');
$routes->post('invite/(:segment)', 'InviteController::accept/$1');

$routes->group('app', ['filter' => 'auth,tenant'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'DashboardController::tenant');
    $routes->post('branch/switch', 'BranchSwitchController::switch');

    $routes->get('staff', 'StaffController::index', ['filter' => 'can:staff.member.view']);
    $routes->post('staff', 'StaffController::create', ['filter' => 'can:staff.member.create']);
    $routes->post('staff/invites', 'StaffController::invite', ['filter' => 'can:staff.member.invite']);
});

$routes->group('platform', ['filter' => 'auth,platform'], static function (RouteCollection $routes): void {
    $routes->get('dashboard', 'DashboardController::platform');
});

/*
 * --------------------------------------------------------------------
 * Pragmatic Hybrid HMVC - Auto-load Module Route Definitions
 * --------------------------------------------------------------------
 */
$moduleRouteFiles = glob(APPPATH . 'Modules/*/Config/Routes.php') ?: [];
sort($moduleRouteFiles, SORT_STRING);

foreach ($moduleRouteFiles as $moduleRouteFile) {
    require $moduleRouteFile;
}
