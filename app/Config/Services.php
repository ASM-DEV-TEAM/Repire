<?php

declare(strict_types=1);

namespace Config;

use App\Services\AuthService;
use App\Services\AuthorizationService;
use App\Services\ContextService;
use App\Services\PlatformBootstrapService;
use App\Services\SequenceService;
use App\Services\EmployeeOnboardingService;
use App\Services\TenantRegistrationService;
use CodeIgniter\Config\BaseService;

/**
 * Application service container bindings.
 */
class Services extends BaseService
{
    public static function context(bool $getShared = true): ContextService
    {
        if ($getShared) {
            return static::getSharedInstance('context');
        }

        return new ContextService();
    }

    public static function sequence(bool $getShared = true): SequenceService
    {
        if ($getShared) {
            return static::getSharedInstance('sequence');
        }

        return new SequenceService();
    }

    public static function accountLedger(bool $getShared = true): \App\Services\AccountLedgerService
    {
        if ($getShared) {
            return static::getSharedInstance('accountLedger');
        }

        return new \App\Services\AccountLedgerService();
    }

    public static function subscription(bool $getShared = true): \App\Services\SubscriptionService
    {
        if ($getShared) {
            return static::getSharedInstance('subscription');
        }

        return new \App\Services\SubscriptionService();
    }

    public static function auth(bool $getShared = true): AuthService
    {
        if ($getShared) {
            return static::getSharedInstance('auth');
        }

        return new AuthService();
    }

    public static function authz(bool $getShared = true): AuthorizationService
    {
        if ($getShared) {
            return static::getSharedInstance('authz');
        }

        return new AuthorizationService();
    }

    public static function tenantRegistration(bool $getShared = true): TenantRegistrationService
    {
        if ($getShared) {
            return static::getSharedInstance('tenantRegistration');
        }

        return new TenantRegistrationService();
    }

    public static function staffOnboarding(bool $getShared = true): EmployeeOnboardingService
    {
        if ($getShared) {
            return static::getSharedInstance('staffOnboarding');
        }

        return new EmployeeOnboardingService();
    }

    public static function platformBootstrap(bool $getShared = true): PlatformBootstrapService
    {
        if ($getShared) {
            return static::getSharedInstance('platformBootstrap');
        }

        return new PlatformBootstrapService();
    }
}
