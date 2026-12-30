<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

final class Subscription extends BaseConfig
{
    /** Trial length in days for new tenants (first-time). */
    public int $trialDays = 14;

    /** Grace period after expiry before workspace becomes read-only. */
    public int $graceDays = 7;

    /** Plan code used for the auto-created trial subscription. */
    public string $defaultTrialPlanCode = 'free';

    /** Manual = admin confirms transfer; gateway = provider webhook confirms. */
    public string $paymentMode = 'manual';
}
