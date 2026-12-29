<?php

declare(strict_types=1);

/**
 * Inventory module permission catalog (module-owned).
 * Collected by Config\Auth at runtime.
 *
 * @return list<string>
 */
return [
    'inventory.item.view',
    'inventory.item.create',
    'inventory.item.update',
    'inventory.item.cost_view',
    'inventory.kit.manage',
    'inventory.stock.view',
    'inventory.stock.consume',
    'inventory.stock.adjust',
    'inventory.receiving.create',
    'inventory.transfer.create',
    'inventory.transfer.receive',
    'inventory.ledger.view',
];
