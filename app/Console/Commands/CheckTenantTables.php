<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PDO;
use PDOException;

class CheckTenantTables extends Command
{
    protected $signature = 'app:check-tenant-tables {tenant_id=testorg}';

    protected $description = 'Check tables in tenant database';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant_id');

        $config = config('database.connections.mysql');
        $dbName = 'tenant'.$tenantId;

        try {
            $pdo = new PDO("mysql:host={$config['host']};dbname={$dbName}", $config['username'], $config['password']);
            $stmt = $pdo->query('SHOW TABLES');
            $this->info("Tables in tenant database '{$tenantId}':");
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $this->line("- {$row[0]}");
            }
        } catch (PDOException $e) {
            $this->error('Error: '.$e->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
