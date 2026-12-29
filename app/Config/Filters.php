<?php

declare(strict_types=1);

namespace Config;

use App\Filters\AuthFilter;
use App\Filters\BranchContextFilter;
use App\Filters\PermissionFilter;
use App\Filters\PlatformFilter;
use App\Filters\TenantContextFilter;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Filter aliases (Auth, Tenant, Branch, Permission & Platform filters added in Phase 2).
     *
     * @var array<string, class-string|list<class-string>>
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'auth'          => AuthFilter::class,
        'tenant'        => TenantContextFilter::class,
        'branch'        => BranchContextFilter::class,
        'platform'      => PlatformFilter::class,
        'can'           => PermissionFilter::class,
        'subscription'  => \App\Filters\SubscriptionFilter::class,
        'modulegate'    => \App\Filters\ModuleGateFilter::class,
    ];

    /**
     * Special framework-level required filters.
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps',
            'pagecache',
        ],
        'after' => [
            'pagecache',
            'performance',
            'toolbar',
        ],
    ];

    /**
     * Global security filters active on every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            'invalidchars',
            'csrf',
            'auth' => [
                'except' => [
                    '',
                    '/',
                    'login',
                    'register',
                    'invite/*',
                    's/*',
                    'assets/*',
                ],
            ],
        ],
        'after' => [
            'secureheaders',
        ],
    ];

    /**
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        'tenant'        => ['before' => ['app/*']],
        'platform'      => ['before' => ['platform/*']],
        'subscription'  => ['before' => ['app/*']],
        'modulegate'    => ['before' => ['app/*']],
    ];
}
