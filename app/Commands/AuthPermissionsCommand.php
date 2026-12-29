<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Auth;
use App\Services\PermissionCompiler;
use App\Services\PermissionMatcher;

class AuthPermissionsCommand extends BaseCommand
{
    protected $group = 'Repire';
    protected $name = 'auth:permissions';
    protected $description = 'Print the Repire Config\Auth permission catalog and group role matrix.';
    protected $usage = 'auth:permissions [--json]';
    protected $options = [
        'json' => 'Print the catalog and role matrix as JSON.',
    ];

    public function run(array $params): int
    {
        $config = config(Auth::class);
        $permissions = $config->permissions;
        $roles = $config->groupRoles;

        if ($this->hasOption('json')) {
            CLI::write(json_encode([
                'permissions' => $permissions,
                'roles'       => $roles,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return 0;
        }

        CLI::write('Repire Auth Permission Catalog', 'yellow');
        CLI::write('Total permissions: ' . count($permissions), 'green');
        CLI::newLine();

        $rows = [];
        foreach ($permissions as $permission) {
            $rows[] = [$permission];
        }
        CLI::table($rows, ['Permission']);

        CLI::newLine();
        CLI::write('Group Role Matrix', 'yellow');

        $compiler = new PermissionCompiler($config);
        $catalog = $config->permissions;

        foreach ($roles as $slug => $definition) {
            $patterns = $definition['permissions'] ?? [];
            $baseUser = [
                'id'                 => 0,
                'tenant_id'          => ($definition['scope'] ?? '') === 'platform' ? null : 1,
                'group_role'         => $slug,
                'is_root'            => $slug === 'super_admin' ? 1 : 0,
                'is_tenant_owner'    => $slug === 'owner' ? 1 : 0,
            ];

            $effective = $compiler->compileForBranch(
                $baseUser,
                ($definition['scope'] ?? '') === 'platform' ? null : 1
            );

            CLI::write(sprintf(
                '%s (%s) - %s',
                $slug,
                (string) ($definition['scope'] ?? 'tenant'),
                (string) ($definition['label'] ?? $slug)
            ), 'cyan');
            CLI::write('  Patterns: ' . implode(', ', $patterns));
            CLI::write('  Effective leaf permissions: ' . count($effective));
        }

        return 0;
    }

    private function hasOption(string $name): bool
    {
        return CLI::getOption($name) !== null;
    }
}
