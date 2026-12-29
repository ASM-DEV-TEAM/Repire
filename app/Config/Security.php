<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Security extends BaseConfig
{
    /**
     * Session-backed CSRF protection supports multi-tab POS & Repair workflows reliably.
     *
     * @var string 'cookie' or 'session'
     */
    public string $csrfProtection = 'session';

    /**
     * Randomize the CSRF Token for added security.
     */
    public bool $tokenRandomize = false;

    /**
     * CSRF form field token name.
     */
    public string $tokenName = 'csrf_repire_token';

    /**
     * CSRF AJAX header name (`X-CSRF-TOKEN` per AGENTS.md).
     */
    public string $headerName = 'X-CSRF-TOKEN';

    /**
     * CSRF Cookie Name (when cookie mode is used).
     */
    public string $cookieName = 'csrf_repire_cookie';

    /**
     * Expiration time in seconds.
     */
    public int $expires = 7200;

    /**
     * Keep token stable across concurrent tabs/AJAX calls within an active session.
     */
    public bool $regenerate = false;

    /**
     * Redirect to previous page with error on failure in production.
     */
    public bool $redirect = (ENVIRONMENT === 'production');
}
