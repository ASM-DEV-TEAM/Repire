<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Debug\Toolbar\Collectors\Database as ToolbarDatabaseCollector;
use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;
use CodeIgniter\HotReloader\HotReloader;

/*
 * --------------------------------------------------------------------
 * Application & Kernel Pipe Events
 * --------------------------------------------------------------------
 */

Events::on('pre_system', static function (): void {
    if (ENVIRONMENT !== 'testing') {
        $value = ini_get('zlib.output_compression');

        if (filter_var($value, FILTER_VALIDATE_BOOLEAN) || (int) $value > 0) {
            throw FrameworkException::forEnabledZlibOutputCompression();
        }

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        ob_start(static fn ($buffer) => $buffer);

        Database::bootstrapSqliteWal();
    }

    if (CI_DEBUG && ! is_cli()) {
        Events::on('DBQuery', ToolbarDatabaseCollector::class . '::collect');
        service('toolbar')->respond();

        if (ENVIRONMENT === 'development') {
            service('routes')->get('__hot-reload', static function (): void {
                (new HotReloader())->run();
            });
        }
    }
});

/*
 * --------------------------------------------------------------------
 * Pragmatic Hybrid HMVC — Auto-load Module Event Subscribers
 * --------------------------------------------------------------------
 * Loads each bounded business vertical's event listeners deterministically
 * from `app/Modules/<Module>/Config/Events.php`.
 */
$moduleEventFiles = glob(APPPATH . 'Modules/*/Config/Events.php') ?: [];
sort($moduleEventFiles, SORT_STRING);

foreach ($moduleEventFiles as $moduleEventFile) {
    require $moduleEventFile;
}
