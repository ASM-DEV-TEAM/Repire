<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Tenant self-registration settings.
 */
class Registration extends BaseConfig
{
    /**
     * When true, newly self-registered tenants are created as "pending"
     * and must be approved by a platform admin before they can sign in.
     */
    public bool $requireTenantApproval = false;
}
