<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

/*
 * --------------------------------------------------------------------
 * Pragmatic Hybrid HMVC — Auto-load Module Route Definitions
 * --------------------------------------------------------------------
 * Loads each bounded business vertical's routes deterministically
 * from `app/Modules/<Module>/Config/Routes.php`.
 */
$moduleRouteFiles = glob(APPPATH . 'Modules/*/Config/Routes.php') ?: [];
sort($moduleRouteFiles, SORT_STRING);

foreach ($moduleRouteFiles as $moduleRouteFile) {
    require $moduleRouteFile;
}
