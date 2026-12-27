<?php

declare(strict_types=1);

require __DIR__ . '/src/OrderImporter.php';

// Demo run with a database in memory: php import.php sample-orders.json
$db = new PDO('sqlite::memory:');
$db->exec(file_get_contents(__DIR__ . '/schema.sql'));
$db->exec("INSERT INTO products VALUES ('SWITCH-24', 5), ('ROUTER-AX', 2)");

$orders = json_decode(file_get_contents($argv[1] ?? __DIR__ . '/sample-orders.json'), true, 512, JSON_THROW_ON_ERROR);
$importer = new OrderImporter($db);

foreach ($orders as $order) {
    echo $order['order_id'], ': ', $importer->import($order), PHP_EOL;
}
