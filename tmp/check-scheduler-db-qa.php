<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$connection = Illuminate\Support\Facades\DB::connection();
echo json_encode([
    'driver' => $connection->getDriverName(),
    'cache' => config('cache.default'),
    'processes' => $connection->select('SELECT ID, COMMAND, TIME, STATE FROM information_schema.PROCESSLIST WHERE DB = DATABASE()'),
    'transactions' => $connection->select('SELECT trx_state, trx_started, trx_wait_started, trx_mysql_thread_id FROM information_schema.INNODB_TRX'),
], JSON_PRETTY_PRINT).PHP_EOL;
