<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;

class CreateTestTenant extends Command
{
    protected $signature = 'app:create-test-tenant {id=testorg : Tenant ID} {domain=testorg.localhost : Domain}';

    protected $description = 'Create a test tenant';

    public function handle(): int
    {
        $id = $this->argument('id');
        $domain = $this->argument('domain');

        $user = User::first();
        if (! $user) {
            $this->error('No user found. Run db:seed first.');

            return Command::FAILURE;
        }

        $tenant = Tenant::firstOrCreate(
            ['id' => $id],
            [
                'name' => 'Test Organization',
                'owner_id' => $user->id,
                'package_id' => 1,
                'status' => 'active',
            ]
        );

        $tenant->domains()->firstOrCreate(['domain' => $domain]);

        $this->info("Tenant '{$id}' created successfully!");

        return Command::SUCCESS;
    }
}
