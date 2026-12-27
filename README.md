# Marketplace order import

A small sample in plain PHP. It imports orders from eBay, Amazon or Shopify and updates the stock.

It is not code from a client or an employer.

## What it handles

- The same order sent twice removes stock only once.
- An order without enough stock changes nothing and can be tried again later.
- Two imports at the same time cannot sell more than the stock.
- A negative quantity is rejected.

## Run

    php import.php sample-orders.json
    php tests/run.php

It needs PHP 8 with PDO SQLite. I tested it with SQLite, not with MariaDB.
