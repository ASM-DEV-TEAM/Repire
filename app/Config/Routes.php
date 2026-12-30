<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public / Guest (no auth required)
$routes->get('/', 'Guest\Home::index');
$routes->get('lang/(:segment)', 'Guest\LocaleController::switch/$1');
$routes->get('pay/(:segment)', 'Guest\BillingPayController::show/$1');
$routes->post('pay/(:segment)', 'Guest\BillingPayController::submit/$1');
$routes->post('webhook/subscription', 'Guest\WebhookController::subscription');

// Authentication & onboarding (no auth required)
$routes->group('', ['namespace' => 'App\Controllers\Auth'], static function (RouteCollection $routes): void {
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::attempt');
    $routes->post('logout', 'AuthController::logout');

    $routes->get('register', 'RegistrationController::index');
    $routes->post('register', 'RegistrationController::create');

    $routes->get('invite/(:segment)', 'InviteController::show/$1');
    $routes->post('invite/(:segment)', 'InviteController::accept/$1');
});

// Shared authenticated dashboard (dispatches by scope)
$routes->get('dashboard', 'DashboardController::index');

// Tenant backoffice (clean root URLs; scope enforced by global filters)
$routes->group('', ['namespace' => 'App\Controllers\Tenant'], static function (RouteCollection $routes): void {
    $routes->post('branch/switch', 'BranchSwitchController::switch');

    $routes->get('employee', 'EmployeeController::index');
    $routes->get('employee/(:num)', 'EmployeeController::show/$1');
    $routes->get('employee/(:num)/edit', 'EmployeeController::edit/$1');
    $routes->post('employee', 'EmployeeController::create');
    $routes->post('employee/invites', 'EmployeeController::invite');
    $routes->post('employee/(:num)', 'EmployeeController::update/$1');
    $routes->post('employee/(:num)/suspend', 'EmployeeController::suspend/$1');
    $routes->post('employee/(:num)/delete', 'EmployeeController::delete/$1');

    $routes->get('settings', 'TenantSettingsController::index');
    $routes->post('settings', 'TenantSettingsController::update');

    $routes->get('subscription', 'TenantSubscriptionController::index');
    $routes->post('subscription/checkout', 'TenantSubscriptionController::checkout');
    $routes->get('subscription/orders/(:num)', 'TenantSubscriptionController::order/$1');
    $routes->post('subscription/orders/(:num)/submit-payment', 'TenantSubscriptionController::submitPayment/$1');

    $routes->get('branches', 'BranchController::index');
    $routes->post('branches', 'BranchController::create');

    $routes->get('customers', 'CustomerController::index');
    $routes->get('customers/create', 'CustomerController::create');
    $routes->post('customers', 'CustomerController::store');
    $routes->get('customers/(:num)', 'CustomerController::show/$1');
    $routes->get('customers/(:num)/edit', 'CustomerController::edit/$1');
    $routes->post('customers/(:num)', 'CustomerController::update/$1');
    $routes->post('customers/(:num)/delete', 'CustomerController::delete/$1');

    $routes->get('suppliers', 'SupplierController::index');
    $routes->get('suppliers/create', 'SupplierController::create');
    $routes->post('suppliers', 'SupplierController::store');
    $routes->get('suppliers/(:num)', 'SupplierController::show/$1');
    $routes->get('suppliers/(:num)/edit', 'SupplierController::edit/$1');
    $routes->post('suppliers/(:num)', 'SupplierController::update/$1');
    $routes->post('suppliers/(:num)/delete', 'SupplierController::delete/$1');
});

// Platform console (clean root URLs; scope enforced by global filters)
$routes->group('', ['namespace' => 'App\Controllers\Platform'], static function (RouteCollection $routes): void {
    $routes->get('tenants', 'PlatformController::index');
    $routes->post('tenants/(:num)/toggle', 'PlatformController::toggleStatus/$1');
    $routes->post('tenants/(:num)/plan', 'PlatformController::setPlan/$1');
    $routes->post('tenants/(:num)/billing-order', 'PlatformController::createBillingOrder/$1');

    $routes->get('plans', 'PlatformPlanController::index');
    $routes->post('plans', 'PlatformPlanController::create');
    $routes->post('plans/(:num)', 'PlatformPlanController::update/$1');
    $routes->post('plans/(:num)/delete', 'PlatformPlanController::delete/$1');

    $routes->get('billing', 'PlatformBillingController::index');
    $routes->post('billing/(:num)/confirm', 'PlatformBillingController::confirm/$1');
    $routes->post('billing/(:num)/reject', 'PlatformBillingController::reject/$1');
    $routes->post('billing/(:num)/link', 'PlatformBillingController::link/$1');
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
