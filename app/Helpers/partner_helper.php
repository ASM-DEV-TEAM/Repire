<?php

declare(strict_types=1);

if (! function_exists('partner_is_customer')) {
    /** @param array<string,mixed>|object|null $partner */
    function partner_is_customer(array|object|null $partner): bool
    {
        $type = partner_type($partner);
        return $type === 'customer' || $type === 'both';
    }
}

if (! function_exists('partner_is_supplier')) {
    /** @param array<string,mixed>|object|null $partner */
    function partner_is_supplier(array|object|null $partner): bool
    {
        $type = partner_type($partner);
        return $type === 'supplier' || $type === 'both';
    }
}

if (! function_exists('partner_type')) {
    /** @param array<string,mixed>|object|null $partner */
    function partner_type(array|object|null $partner): string
    {
        if (is_array($partner)) {
            return strtolower(trim((string) ($partner['type'] ?? '')));
        }
        if (is_object($partner) && isset($partner->type)) {
            return strtolower(trim((string) $partner->type));
        }

        return '';
    }
}

if (! function_exists('partner_type_options')) {
    /** @return list<string> */
    function partner_type_options(): array
    {
        return ['customer', 'supplier', 'both'];
    }
}
