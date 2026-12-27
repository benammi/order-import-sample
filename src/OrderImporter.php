<?php

declare(strict_types=1);

final class OrderImporter
{
    public function __construct(private PDO $db)
    {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** Returns "imported", "duplicate" or "rejected". */
    public function import(array $order): string
    {
        if (!$this->isValid($order)) {
            return 'rejected';
        }

        $this->db->beginTransaction();

        try {
            // The primary key stops the same order from removing stock twice.
            try {
                $this->db->prepare('INSERT INTO orders (marketplace, order_id) VALUES (?, ?)')
                    ->execute([$order['marketplace'], $order['order_id']]);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $this->db->rollBack();
                return 'duplicate';
            }

            // Check and remove stock in one query, so two imports cannot oversell.
            $take = $this->db->prepare(
                'UPDATE products SET quantity = quantity - ? WHERE sku = ? AND quantity >= ?'
            );

            foreach ($order['lines'] as $line) {
                $take->execute([$line['quantity'], $line['sku'], $line['quantity']]);

                if ($take->rowCount() === 0) {
                    $this->db->rollBack();
                    return 'rejected';
                }
            }

            $this->db->commit();
            return 'imported';
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function isValid(array $order): bool
    {
        if (!is_string($order['marketplace'] ?? null) || !is_string($order['order_id'] ?? null)) {
            return false;
        }

        if (!is_array($order['lines'] ?? null) || $order['lines'] === []) {
            return false;
        }

        foreach ($order['lines'] as $line) {
            $quantity = $line['quantity'] ?? null;

            // A negative quantity would add stock.
            if (!is_string($line['sku'] ?? null) || !is_int($quantity) || $quantity < 1) {
                return false;
            }
        }

        return true;
    }
}
