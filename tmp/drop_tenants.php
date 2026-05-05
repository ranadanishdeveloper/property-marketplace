<?php

use Illuminate\Support\Facades\DB;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$dbs = DB::select("SHOW DATABASES LIKE 'tenant%'");
foreach ($dbs as $db) {
    if (isset($db->{'Database (tenant%)'})) {
        $dbName = $db->{'Database (tenant%)'};
        DB::statement("DROP DATABASE `$dbName`");
        echo "Dropped $dbName\n";
    }
}
