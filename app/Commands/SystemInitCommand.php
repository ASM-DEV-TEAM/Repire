<?php

declare(strict_types=1);

namespace App\Commands;

use App\Services\PlatformBootstrapService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SystemInitCommand extends BaseCommand
{
    protected $group = 'Repire';
    protected $name = 'system:init';
    protected $description = 'Create the singleton root super_admin account (aborts if one already exists).';
    protected $usage = 'system:init [--name "Full Name"] [--email root@example.com] [--password Secret123!]';
    protected $options = [
        'name'     => 'Root super_admin full name.',
        'email'    => 'Root super_admin email address.',
        'password' => 'Root super_admin password (minimum 8 characters).',
    ];

    public function run(array $params): int
    {
        $bootstrap = new PlatformBootstrapService();

        if ($bootstrap->rootExists()) {
            CLI::error('Root super_admin already exists. Singleton initialization aborted.');

            return 1;
        }

        $name = $this->option($params, 'name');
        if ($name === null || $name === '') {
            $name = CLI::prompt('Root super_admin full name', null, 'required');
        }

        $email = $this->option($params, 'email');
        if ($email === null || $email === '') {
            $email = CLI::prompt('Root super_admin email', null, 'required|valid_email');
        }

        $password = $this->option($params, 'password');
        if ($password === null || $password === '') {
            $password = CLI::prompt('Root super_admin password', null, 'required|min_length[8]');
        }

        try {
            $user = $bootstrap->createRootSuperAdmin($name, $email, $password);
        } catch (\Throwable $e) {
            CLI::error($e->getMessage());

            return 1;
        }

        CLI::write('Root super_admin created successfully.', 'green');
        CLI::write('Email: ' . (string) ($user['email'] ?? $email));
        CLI::write('ID: ' . (string) ($user['id'] ?? ''));

        return 0;
    }

    private function option(array $params, string $name): ?string
    {
        $value = $params[$name] ?? null;
        if ($value === null) {
            $value = CLI::getOption($name);
        }

        if ($value === null || $value === true) {
            foreach (CLI::getOptions() as $key => $candidate) {
                if (str_starts_with((string) $key, $name . '=')) {
                    $value = substr((string) $key, strlen($name) + 1);
                    break;
                }
            }
        }

        if ($value === null || $value === true || $value === false) {
            return null;
        }

        return trim((string) $value);
    }
}
