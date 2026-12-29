<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\AutoloadConfig;

/**
 * Autoloader Configuration (Pragmatic Hybrid HMVC)
 * - `App\`     -> `app/` (Core SaaS Kernel)
 * - `Modules\` -> `app/Modules/` (Inventory, Accounting, Repair, POS)
 */
class Autoload extends AutoloadConfig
{
    /**
     * PSR-4 Namespace Mappings
     *
     * @var array<string, list<string>|string>
     */
    public $psr4 = [
        APP_NAMESPACE => APPPATH,
        'Modules'     => APPPATH . 'Modules',
    ];

    /**
     * Class Map
     *
     * @var array<string, string>
     */
    public $classmap = [];

    /**
     * Non-class bootstrap files
     *
     * @var list<string>
     */
    public $files = [];

    /**
     * Globally autoloaded helpers
     *
     * @var list<string>
     */
    public $helpers = [
        'url',
        'form',
        'money',
        'auth',
        'menu',
    ];
}
