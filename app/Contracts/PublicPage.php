<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Marker for controllers that serve public static pages rendered with layouts/public.
 * Used by cache/version filters to apply browser-local cache policy.
 */
interface PublicPage
{
}
