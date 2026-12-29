<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Events\AccountTransactionPosted;

class EventsListCommand extends BaseCommand
{
    protected $group = 'Repire';
    protected $name = 'events:list';
    protected $description = 'List Repire Kernel Pipe events and module subscribers.';
    protected $usage = 'events:list [--json]';
    protected $options = [
        'json' => 'Print as JSON.',
    ];

    public function run(array $params): int
    {
        $events = [
            'App\\Events\\AccountTransactionPosted' => AccountTransactionPosted::NAME,
            'App\\Events\\RepairPartRequisitioned' => \App\Events\RepairPartRequisitioned::NAME,
            'App\\Events\\RepairPartReturned' => \App\Events\RepairPartReturned::NAME,
            'App\\Events\\RepairDepositCollected' => \App\Events\RepairDepositCollected::NAME,
            'App\\Events\\RepairStatusChanged' => \App\Events\RepairStatusChanged::NAME,
            'App\\Events\\PosSaleCompleted' => \App\Events\PosSaleCompleted::NAME,
            'App\\Events\\PosSaleReturned' => \App\Events\PosSaleReturned::NAME,
            'App\\Events\\InventoryReceivingPosted' => \App\Events\InventoryReceivingPosted::NAME,
            'App\\Events\\LowStockReached' => \App\Events\LowStockReached::NAME,
        ];

        if ($this->hasOption('json')) {
            CLI::write(json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return 0;
        }

        CLI::write('Repire Kernel Pipe Events', 'yellow');
        CLI::newLine();
        $rows = [];
        foreach ($events as $class => $name) {
            $rows[] = [substr($class, strrpos($class, '\\') + 1), $name];
        }
        CLI::table($rows, ['Event Class', 'NAME']);
        return 0;
    }

    private function hasOption(string $name): bool
    {
        return CLI::getOption($name) !== null;
    }
}