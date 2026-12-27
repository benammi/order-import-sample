<?php

declare(strict_types=1);

require __DIR__ . '/../src/OrderImporter.php';

$db = new PDO('sqlite::memory:');
$db->exec(file_get_contents(__DIR__ . '/../schema.sql'));
$db->exec("INSERT INTO products VALUES ('A', 5), ('B', 1)");
$importer = new OrderImporter($db);
$failed = 0;

function check(string $name, mixed $expected, mixed $actual): void
{
    global $failed;
    $ok = $expected === $actual;
    $failed += $ok ? 0 : 1;
    echo $ok ? 'ok   ' : 'FAIL ', $name, PHP_EOL;
}

function stock(PDO $db, string $sku): int
{
    $query = $db->prepare('SELECT quantity FROM products WHERE sku = ?');
    $query->execute([$sku]);
    return (int) $query->fetchColumn();
}

function order(string $id, array ...$lines): array
{
    return ['marketplace' => 'ebay', 'order_id' => $id, 'lines' => $lines];
}

check('order is imported', 'imported', $importer->import(order('1', ['sku' => 'A', 'quantity' => 2])));
check('stock goes down', 3, stock($db, 'A'));
check('same order again is a duplicate', 'duplicate', $importer->import(order('1', ['sku' => 'A', 'quantity' => 2])));
check('duplicate does not remove stock', 3, stock($db, 'A'));

$twoLines = order('2', ['sku' => 'A', 'quantity' => 1], ['sku' => 'B', 'quantity' => 9]);
check('not enough stock is rejected', 'rejected', $importer->import($twoLines));
check('rejected order changes nothing', 3, stock($db, 'A'));
check('rejected order can be tried again', 'imported', $importer->import(order('2', ['sku' => 'A', 'quantity' => 1])));

check('unknown product is rejected', 'rejected', $importer->import(order('3', ['sku' => 'X', 'quantity' => 1])));
check('negative quantity is rejected', 'rejected', $importer->import(order('4', ['sku' => 'A', 'quantity' => -5])));
check('stock is still correct', 2, stock($db, 'A'));

exit($failed === 0 ? 0 : 1);
