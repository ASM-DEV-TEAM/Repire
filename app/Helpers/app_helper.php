<?php

declare(strict_types=1);

if (! function_exists('app_version')) {
    /**
     * Version token for browser cache invalidation / asset busting.
     * Change via `app.version` (env) or Config\App::$appVersion on deploy.
     */
    function app_version(): string
    {
        $version = config('App')->appVersion ?? 'dev';
        $version = trim((string) $version);

        return $version !== '' ? $version : 'dev';
    }
}