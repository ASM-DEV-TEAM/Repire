<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attempt');
$routes->post('logout', 'AuthController::logout');

$routes->get('register', 'RegistrationController::index');
$routes->post('register', 'RegistrationController::create');

$routes->get('invite/(:segment)', 'InviteController::show/$1');
$routes->post('invite/(:segment)', 'InviteController::accept/$1');

$tenantFilters = ['filter' => ['tenant', 'subscription', 'modulegate']];
$platformFilters = ['filter' => 'platform'];

// Shared dashboard (dispatches by scope)
$routes->get('dashboard', 'DashboardController::index');

// Tenant backoffice (root, no /app prefix)
$routes->post('branch/switch', 'BranchSwitchController::switch', $tenantFilters);

$routes->get('employee', 'EmployeeController::index', $tenantFilters);
$routes->get('employee/(:num)/edit', 'EmployeeController::edit/$1', $tenantFilters);
$routes->post('employee', 'EmployeeController::create', $tenantFilters);
$routes->post('employee/(:num)', 'EmployeeController::update/$1', $tenantFilters);
$routes->post('employee/(:num)/suspend', 'EmployeeController::suspend/$1', $tenantFilters);
$routes->post('employee/(:num)/delete', 'EmployeeController::delete/$1', $tenantFilters);
$routes->post('staff/invites', 'EmployeeController::invite', $tenantFilters);

$routes->get('settings', 'TenantSettingsController::index', $tenantFilters);
$routes->post('settings', 'TenantSettingsController::update', $tenantFilters);

$routes->get('subscription', 'TenantSubscriptionController::index', $tenantFilters);

$routes->get('branches', 'BranchController::index', $tenantFilters);
$routes->post('branches', 'BranchController::create', $tenantFilters);

$routes->get('customers', 'CustomerController::index', $tenantFilters);
$routes->get('customers/create', 'CustomerController::create', $tenantFilters);
$routes->post('customers', 'CustomerController::store', $tenantFilters);
$routes->get('customers/(:num)/edit', 'CustomerController::edit/$1', $tenantFilters);
$routes->post('customers/(:num)', 'CustomerController::update/$1', $tenantFilters);
$routes->post('customers/(:num)/delete', 'CustomerController::delete/$1', $tenantFilters);

$routes->get('suppliers', 'SupplierController::index', $tenantFilters);
$routes->get('suppliers/create', 'SupplierController::create', $tenantFilters);
$routes->post('suppliers', 'SupplierController::store', $tenantFilters);
$routes->get('suppliers/(:num)/edit', 'SupplierController::edit/$1', $tenantFilters);
$routes->post('suppliers/(:num)', 'SupplierController::update/$1', $tenantFilters);
$routes->post('suppliers/(:num)/delete', 'SupplierController::delete/$1', $tenantFilters);

// Platform console (root, no /platform prefix)
$routes->get('tenants', 'PlatformController::index', $platformFilters);
$routes->post('tenants/(:num)/toggle', 'PlatformController::toggleStatus/$1', $platformFilters);
$routes->post('tenants/(:num)/plan', 'PlatformController::setPlan/$1', $platformFilters);

$routes->get('plans', 'PlatformPlanController::index', $platformFilters);
$routes->post('plans', 'PlatformPlanController::create', $platformFilters);
$routes->post('plans/(:num)', 'PlatformPlanController::update/$1', $platformFilters);
$routes->post('plans/(:num)/delete', 'PlatformPlanController::delete/$1', $platformFilters);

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