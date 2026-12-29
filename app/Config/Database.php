<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Database\Config;
use SQLite3;

/**
 * Dual-Driver Database Configuration
 * - Development (`default`): SQLite3 (`writable/database/repire_dev.sqlite`, foreignKeys = true, WAL mode)
 * - Testing (`tests`):       SQLite3 (`:memory:`, foreignKeys = true)
 * - Production (`default` via `.env`): MySQLi (`utf8mb4`, `utf8mb4_unicode_ci`, `strictOn = true`)
 */
class Database extends Config
{
    /**
     * Centralized directory holding all Migrations and Seeds.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    /**
     * Active connection group when none is specified.
     */
    public string $defaultGroup = 'default';

    /**
     * Default connection (SQLite3 in development; overridden via `.env` to MySQLi in production).
     *
     * @var array<string, mixed>
     */
    public array $default = [
        'DSN'          => '',
        'hostname'     => '127.0.0.1',
        'username'     => '',
        'password'     => '',
        'database'     => 'database/repire_dev.sqlite',
        'DBDriver'     => 'SQLite3',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_unicode_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => true,
        'failover'     => [],
        'port'         => 3306,
        'numberNative' => false,
        'foundRows'    => false,
        'foreignKeys'  => true,
        'busyTimeout'  => 5000,
        'synchronous'  => 1,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * In-memory SQLite3 connection used by PHPUnit tests.
     *
     * @var array<string, mixed>
     */
    public array $tests = [
        'DSN'         => '',
        'hostname'    => '127.0.0.1',
        'username'    => '',
        'password'    => '',
        'database'    => ':memory:',
        'DBDriver'    => 'SQLite3',
        'DBPrefix'    => '',
        'pConnect'    => false,
        'DBDebug'     => true,
        'charset'     => 'utf8',
        'DBCollat'    => '',
        'swapPre'     => '',
        'encrypt'     => false,
        'compress'    => false,
        'strictOn'    => true,
        'failover'    => [],
        'port'        => 3306,
        'foreignKeys' => true,
        'busyTimeout' => 1000,
        'synchronous' => null,
        'dateFormat'  => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();

        if (ENVIRONMENT === 'testing') {
            $this->defaultGroup = 'tests';
        }

        $this->default = $this->normalizeSqliteGroup($this->default);
        $this->tests   = $this->normalizeSqliteGroup($this->tests);
    }

    /**
     * Ensures file-backed SQLite3 database paths resolve consistently under WRITEPATH
     * across Windows and POSIX platforms and that their parent directory exists.
     *
     * @param array<string, mixed> $group
     *
     * @return array<string, mixed>
     */
    private function normalizeSqliteGroup(array $group): array
    {
        if (($group['DBDriver'] ?? '') !== 'SQLite3') {
            return $group;
        }

        $database = trim((string) ($group['database'] ?? ''));

        if ($database === '' || $database === ':memory:') {
            return $group;
        }

        if (! self::isAbsolutePath($database)) {
            $normalized = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $database), DIRECTORY_SEPARATOR);
            $database   = WRITEPATH . $normalized;
        }

        $directory = dirname($database);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $group['database'] = $database;

        return $group;
    }

    /**
     * Bootstraps SQLite WAL journal mode and foreign key enforcement on a file-backed SQLite3 group.
     * No-ops safely for `:memory:` or non-SQLite3 drivers (such as production MySQLi).
     */
    public static function bootstrapSqliteWal(?array $groupConfig = null): ?string
    {
        $config = $groupConfig ?? config(self::class)->default;

        if (($config['DBDriver'] ?? '') !== 'SQLite3') {
            return null;
        }

        $dbPath = (string) ($config['database'] ?? '');
        if ($dbPath === '' || $dbPath === ':memory:') {
            return null;
        }

        $directory = dirname($dbPath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $sqlite = new SQLite3($dbPath);
        $sqlite->enableExceptions(true);
        $sqlite->busyTimeout((int) ($config['busyTimeout'] ?? 5000));
        $mode = (string) $sqlite->querySingle('PRAGMA journal_mode = WAL;');
        $sqlite->exec('PRAGMA foreign_keys = ON;');
        $sqlite->close();

        return strtolower($mode);
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1;
    }
}
