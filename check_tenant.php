<?php

use Illuminate\Contracts\Console\Kernel;

$app = require base_path('bootstrap/app.php');
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$config = config('database.connections.mysql');
$dbName = 'stellaconnect_testorg';

try {
    $pdo = new PDO("mysql:host={$config['host']};dbname={$dbName}", $config['username'], $config['password']);
    $stmt = $pdo->query('SHOW TABLES');
    echo "Tables in tenant database 'testorg':\n";
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        echo "- {$row[0]}\n";
    }
} catch (PDOException $e) {
    echo 'Error: '.$e->getMessage()."\n";
}
