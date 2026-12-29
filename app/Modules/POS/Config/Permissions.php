<?php

declare(strict_types=1);

/**
 * POS module permission catalog (module-owned).
 * Collected by Config\Auth at runtime.
 *
 * @return list<string>
 */
return [
    'pos.sale.view',
    'pos.sale.create',
    'pos.sale.suspend',
    'pos.sale.return',
    'pos.sale.void',
    'pos.discount.apply',
    'pos.price.override',
];
