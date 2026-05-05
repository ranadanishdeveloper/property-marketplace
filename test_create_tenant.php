<?php

$app = require base_path('bootstrap/app.php');
$app->make(Kernel::class)->bootstrap();

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

$user = User::first();
if (! $user) {
    echo "No user found. Run db:seed first.\n";
    exit(1);
}

$tenant = Tenant::firstOrCreate(
    ['id' => 'testorg'],
    [
        'name' => 'Test Organization',
        'owner_id' => $user->id,
        'package_id' => 1,
        'status' => 'active',
    ]
);

$tenant->domains()->firstOrCreate(['domain' => 'testorg.localhost']);

echo "Tenant 'testorg' created successfully!\n";
