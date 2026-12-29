<?php

declare(strict_types=1);

namespace App\Models;

final class PersonModel extends BaseTenantModel
{
    protected $table            = 'people';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'tenant_id',
        'first_name',
        'last_name',
        'phone',
        'email',
        'tax_id',
        'address',
        'notes',
    ];

    protected array $casts = [
        'id'        => 'integer',
        'tenant_id' => 'integer',
    ];

    public static function displayName(array $person): string
    {
        $first = trim((string) ($person['first_name'] ?? ''));
        $last  = trim((string) ($person['last_name'] ?? ''));
        $name  = trim($first . ' ' . $last);

        return $name !== '' ? $name : trim((string) ($person['display_name'] ?? ''));
    }
}
