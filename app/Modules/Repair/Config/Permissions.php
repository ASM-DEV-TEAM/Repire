<?php

declare(strict_types=1);

/**
 * Repair module permission catalog (module-owned).
 * Collected by Config\Auth at runtime.
 *
 * @return list<string>
 */
return [
    'repair.device.view',
    'repair.device.manage',
    'repair.ticket.view',
    'repair.ticket.create',
    'repair.ticket.update',
    'repair.ticket.assign',
    'repair.ticket.delete',
    'repair.diagnostic.view',
    'repair.diagnostic.record',
    'repair.part.requisition',
    'repair.part.return',
    'repair.status.transition',
    'repair.status.cancel',
    'repair.price.override',
    'repair.warranty.claim',
];
