<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;

echo "outlets table: " . (Schema::hasTable('outlets') ? 'YES' : 'NO') . "\n";
echo "staff table:   " . (Schema::hasTable('staff') ? 'YES' : 'NO') . "\n";
echo "users outlet_id column: " . (Schema::hasColumn('users', 'outlet_id') ? 'YES' : 'NO') . "\n";
