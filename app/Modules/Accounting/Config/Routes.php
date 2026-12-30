<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->group('accounting', static function (RouteCollection $routes): void {
    $routes->get('/', 'Modules\Accounting\Controllers\AccountingController::index');
    $routes->post('accounts', 'Modules\Accounting\Controllers\AccountingController::storeAccount');
    $routes->post('shifts/open', 'Modules\Accounting\Controllers\AccountingController::openShift');
    $routes->post('shifts/(:num)/close', 'Modules\Accounting\Controllers\AccountingController::closeShift/$1');
    $routes->post('expenses', 'Modules\Accounting\Controllers\AccountingController::storeExpense');
    $routes->post('payments', 'Modules\Accounting\Controllers\AccountingController::storePayment');
    $routes->post('deposits', 'Modules\Accounting\Controllers\AccountingController::storeDeposit');
    $routes->post('credit-settlements', 'Modules\Accounting\Controllers\AccountingController::storeCreditSettlement');
    $routes->get('ledger', 'Modules\Accounting\Controllers\AccountingController::ledger');
});
