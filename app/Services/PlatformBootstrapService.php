<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\UserModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

final class PlatformBootstrapService
{
    public function __construct(private readonly ?BaseConnection $db = null)
    {
    }

    public function rootExists(): bool
    {
        $row = Database::connect()
            ->table('users')
            ->groupStart()
                ->where('is_root', 1)
                ->orWhere('group_role', 'super_admin')
            ->groupEnd()
            ->where('tenant_id', null)
            ->get()
            ->getRowArray();

        return is_array($row);
    }

    /**
     * @return array<string,mixed>
     */
    public function createRootSuperAdmin(string $fullName, string $email, string $password): array
    {
        $fullName = trim($fullName);
        $email    = AuthService::normalizeEmail($email);

        if ($fullName === '' || strlen($fullName) > 150) {
            throw new DomainException('Full name is required and must be 150 characters or fewer.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new DomainException('A valid email address is required.');
        }

        if (strlen($password) < 8) {
            throw new DomainException('Password must be at least 8 characters.');
        }

        if ($this->rootExists()) {
            throw new DomainException('Root super_admin already exists. Initialization aborted.');
        }

        $users = new UserModel();
        if ($users->findByEmail($email) !== null) {
            throw new DomainException('That email address is already registered.');
        }

        $db = $this->db ?? Database::connect();
        $db->transException(true)->transStart();

        try {
            $userId = (new UserModel())->insert([
                'tenant_id'            => null,
                'person_id'            => null,
                'email'                => $email,
                'password_hash'        => password_hash($password, PASSWORD_DEFAULT),
                'full_name'            => $fullName,
                'phone'                => null,
                'group_role'           => 'super_admin',
                'is_root'              => 1,
                'must_change_password' => 0,
                'status'               => 'active',
                'permissions_version'  => 1,
            ]);

            if (! is_int($userId) || $userId <= 0) {
                throw new DomainException('Unable to create root super_admin.');
            }

            $db->transComplete();
        } catch (Throwable $e) {
            $db->transRollback();

            if ($e instanceof DomainException) {
                throw $e;
            }

            throw new DomainException('Unable to create root super_admin.');
        }

        $user = (new UserModel())->find($userId);

        return is_array($user) ? $user : [];
    }
}
