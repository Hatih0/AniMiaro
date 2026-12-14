<?php

namespace app\models;

use flight\database\PdoWrapper;
use PDO;
use Throwable;

class OrderModel
{
    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function countOrdersForAdmin(): int
    {
        $result = $this->db
            ->runQuery('SELECT COUNT(*) AS count FROM "Order"')
            ->fetch(PDO::FETCH_ASSOC);

        return (int) $result['count'];
    }

    public function getDraftForClient(int $clientId): ?array
    {
        $order = $this->db->runQuery(
            'SELECT id, status, total_amount, created_at
             FROM "Order"
             WHERE client_id = ? AND status = \'draft\'
             ORDER BY id DESC
             LIMIT 1',
            [$clientId]
        )->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }

        $order['items'] = $this->getLines((int) $order['id']);

        return $order;
    }

    public function addProductToDraft(int $clientId, int $productId, int $quantity): bool
    {
        if ($clientId < 1 || $productId < 1 || $quantity < 1 || $quantity > 1000) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $product = $this->db->runQuery(
                'SELECT id, price FROM product WHERE id = ? AND is_published = 1',
                [$productId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                $this->db->rollBack();
                return false;
            }

            $order = $this->db->runQuery(
                'SELECT id FROM "Order" WHERE client_id = ? AND status = \'draft\' ORDER BY id DESC LIMIT 1',
                [$clientId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                $this->db->runQuery(
                    'INSERT INTO "Order" (client_id, status, total_amount) VALUES (?, \'draft\', 0)',
                    [$clientId]
                );
                $orderId = (int) $this->db->lastInsertId();
            } else {
                $orderId = (int) $order['id'];
            }

            $line = $this->db->runQuery(
                'SELECT id, quantity, unit_price FROM "OrderLine" WHERE order_id = ? AND product_id = ?',
                [$orderId, $productId]
            )->fetch(PDO::FETCH_ASSOC);

            if ($line) {
                $newQuantity = (int) $line['quantity'] + $quantity;
                if ($newQuantity > 1000) {
                    $this->db->rollBack();
                    return false;
                }
                $unitPrice = (float) $line['unit_price'];
                $subtotal = round($unitPrice * $newQuantity, 2);
                $this->db->runQuery(
                    'UPDATE "OrderLine" SET quantity = ?, subtotal = ? WHERE id = ? AND order_id = ?',
                    [$newQuantity, $subtotal, $line['id'], $orderId]
                );
            } else {
                $unitPrice = round((float) $product['price'], 2);
                $subtotal = round($unitPrice * $quantity, 2);
                $this->db->runQuery(
                    'INSERT INTO "OrderLine" (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)',
                    [$orderId, $productId, $quantity, $unitPrice, $subtotal]
                );
            }

            $this->recalculateTotal($orderId);
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function updateDraftLine(int $clientId, int $lineId, int $quantity): string
    {
        if ($clientId < 1 || $lineId < 1 || $quantity < 0 || $quantity > 1000) {
            return 'invalid';
        }

        $this->db->beginTransaction();
        try {
            $line = $this->db->runQuery(
                'SELECT ol.id, ol.order_id, ol.unit_price
                 FROM "OrderLine" ol
                 JOIN "Order" o ON o.id = ol.order_id
                 WHERE ol.id = ? AND o.client_id = ? AND o.status = \'draft\'',
                [$lineId, $clientId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$line) {
                $this->db->rollBack();
                return 'not_found';
            }

            $orderId = (int) $line['order_id'];
            if ($quantity === 0) {
                $this->db->runQuery(
                    'DELETE FROM "OrderLine" WHERE id = ? AND order_id = ?',
                    [$lineId, $orderId]
                );
                $remainingLines = (int) $this->db->runQuery(
                    'SELECT COUNT(*) FROM "OrderLine" WHERE order_id = ?',
                    [$orderId]
                )->fetchColumn();
                if ($remainingLines === 0) {
                    $this->db->runQuery(
                        'DELETE FROM "Order" WHERE id = ? AND client_id = ? AND status = \'draft\'',
                        [$orderId, $clientId]
                    );
                    $this->db->commit();
                    return 'empty';
                }
            } else {
                $unitPrice = (float) $line['unit_price'];
                $this->db->runQuery(
                    'UPDATE "OrderLine" SET quantity = ?, subtotal = ? WHERE id = ? AND order_id = ?',
                    [$quantity, round($unitPrice * $quantity, 2), $lineId, $orderId]
                );
            }

            $this->recalculateTotal($orderId);
            $this->db->commit();

            return 'updated';
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function validateDraftForClient(int $clientId): array
    {
        $this->db->beginTransaction();
        try {
            $order = $this->db->runQuery(
                'SELECT id, total_amount
                 FROM "Order"
                 WHERE client_id = ? AND status = \'draft\'
                 ORDER BY id DESC
                 LIMIT 1',
                [$clientId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                $this->db->rollBack();
                return ['order_id' => null, 'error' => 'empty'];
            }

            $orderId = (int) $order['id'];
            $lines = $this->db->runQuery(
                'SELECT ol.product_id, ol.quantity, ol.unit_price, ol.subtotal, p.is_published
                 FROM "OrderLine" ol
                 JOIN product p ON p.id = ol.product_id
                 WHERE ol.order_id = ?
                 ORDER BY ol.id',
                [$orderId]
            )->fetchAll(PDO::FETCH_ASSOC);
            if ($lines === []) {
                $this->db->rollBack();
                return ['order_id' => null, 'error' => 'empty'];
            }

            foreach ($lines as $line) {
                if ((int) $line['is_published'] !== 1) {
                    $this->db->rollBack();
                    return ['order_id' => null, 'error' => 'unavailable'];
                }
            }

            $total = 0.0;
            foreach ($lines as $line) {
                $subtotal = round((float) $line['unit_price'] * (int) $line['quantity'], 2);
                $total = round($total + $subtotal, 2);
                $this->db->runQuery(
                    'UPDATE "OrderLine" SET subtotal = ? WHERE order_id = ? AND product_id = ?',
                    [$subtotal, $orderId, $line['product_id']]
                );
            }

            $reference = 'FAC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $this->db->runQuery(
                "INSERT INTO invoice (reference, client_id, client_partielle_id, total_amount, status)
                 VALUES (?, ?, NULL, ?, 'impayee')",
                [$reference, $clientId, $total]
            );
            $invoiceId = (int) $this->db->lastInsertId();

            foreach ($lines as $line) {
                $this->db->runQuery(
                    'INSERT INTO invoice_detail (invoice_id, service_id, product_id, quantity, unit_price, subtotal)
                     VALUES (?, NULL, ?, ?, ?, ?)',
                    [
                        $invoiceId,
                        $line['product_id'],
                        $line['quantity'],
                        $line['unit_price'],
                        round((float) $line['unit_price'] * (int) $line['quantity'], 2),
                    ]
                );
            }

            $this->db->runQuery(
                'UPDATE "Order" SET invoice_id = ?, status = \'validated\', total_amount = ?
                 WHERE id = ? AND client_id = ? AND status = \'draft\'',
                [$invoiceId, $total, $orderId, $clientId]
            );
            $this->db->commit();

            return ['order_id' => $orderId, 'error' => null];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function getOrdersForClient(int $clientId): array
    {
        return $this->db->runQuery(
            'SELECT o.id, o.status, o.total_amount, o.created_at, i.reference AS invoice_reference, i.status AS invoice_status
             FROM "Order" o
             LEFT JOIN invoice i ON i.id = o.invoice_id
             WHERE o.client_id = ? AND o.status <> \'draft\'
             ORDER BY o.created_at DESC, o.id DESC',
            [$clientId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderForClient(int $orderId, int $clientId): ?array
    {
        $order = $this->db->runQuery(
            'SELECT o.id, o.client_id, o.status, o.total_amount, o.created_at, i.reference AS invoice_reference, i.status AS invoice_status
             FROM "Order" o
             LEFT JOIN invoice i ON i.id = o.invoice_id
             WHERE o.id = ? AND o.client_id = ? AND o.status <> \'draft\'',
            [$orderId, $clientId]
        )->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }

        $order['items'] = $this->getLines($orderId);
        $order['statusHistory'] = $this->getStatusHistory($orderId);

        return $order;
    }

    public function getOrdersForAdmin(array $filters = []): array
    {
        $where = [];
        $parameters = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = '(CAST(o.id AS TEXT) LIKE ? OR u.username LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR i.reference LIKE ?)';
            $needle = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $search) . '%';
            array_push($parameters, $needle, $needle, $needle, $needle, $needle);
        }

        $status = (string) ($filters['status'] ?? 'all');
        if (in_array($status, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
            $where[] = 'o.status = ?';
            $parameters[] = $status;
        }

        $startDate = (string) ($filters['start_date'] ?? '');
        $endDate = (string) ($filters['end_date'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $where[] = 'date(o.created_at) >= date(?)';
            $parameters[] = $startDate;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $where[] = 'date(o.created_at) <= date(?)';
            $parameters[] = $endDate;
        }

        $sortColumns = [
            'id' => 'o.id',
            'client' => 'COALESCE(u.nom, u.username)',
            'date' => 'o.created_at',
            'status' => 'o.status',
            'total' => 'o.total_amount',
        ];
        $sort = (string) ($filters['sort'] ?? 'date');
        $sortColumn = $sortColumns[$sort] ?? $sortColumns['date'];
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $sql = 'SELECT o.id, o.status, o.total_amount, o.created_at, i.reference AS invoice_reference,
                       COALESCE(NULLIF(TRIM(COALESCE(u.prenom, \'\') || \' \' || COALESCE(u.nom, \'\')), \'\'), u.username) AS client_name
                FROM "Order" o
                JOIN user u ON u.id = o.client_id
                LEFT JOIN invoice i ON i.id = o.invoice_id';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ' . $sortColumn . ' ' . $direction . ', o.id DESC';

        return $this->db->runQuery($sql, $parameters)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderForAdmin(int $orderId): ?array
    {
        $order = $this->db->runQuery(
            'SELECT o.id, o.client_id, o.status, o.total_amount, o.created_at, o.invoice_id,
                    i.reference AS invoice_reference, i.status AS invoice_status,
                    COALESCE(NULLIF(TRIM(COALESCE(u.prenom, \'\') || \' \' || COALESCE(u.nom, \'\')), \'\'), u.username) AS client_name
             FROM "Order" o
             JOIN user u ON u.id = o.client_id
             LEFT JOIN invoice i ON i.id = o.invoice_id
             WHERE o.id = ?',
            [$orderId]
        )->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }

        $order['items'] = $this->getLines($orderId);
        $order['statusHistory'] = $this->getStatusHistory($orderId);

        return $order;
    }

    public function changeStatusByAdmin(int $orderId, string $newStatus, ?int $changedBy = null): string
    {
        $transitions = self::getAllowedStatusTransitions();
        if (!array_key_exists($newStatus, $transitions)) {
            return 'invalid_status';
        }

        $this->db->beginTransaction();
        try {
            $order = $this->db->runQuery(
                'SELECT id, status, invoice_id FROM "Order" WHERE id = ?',
                [$orderId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                $this->db->rollBack();
                return 'not_found';
            }
            if ($order['status'] === $newStatus) {
                $this->db->rollBack();
                return 'unchanged';
            }
            if (!in_array($newStatus, $transitions[$order['status']] ?? [], true)) {
                $this->db->rollBack();
                return 'invalid_transition';
            }

            if ($newStatus === 'cancelled' && $order['invoice_id'] !== null) {
                $paymentCount = (int) $this->db->runQuery(
                    'SELECT COUNT(*) FROM payment_mere WHERE invoice_id = ?',
                    [$order['invoice_id']]
                )->fetchColumn();
                if ($paymentCount > 0) {
                    $this->db->rollBack();
                    return 'has_payments';
                }
                $this->db->runQuery(
                    'UPDATE invoice SET status = \'annulee\' WHERE id = ?',
                    [$order['invoice_id']]
                );
            }

            $this->db->runQuery(
                'UPDATE "Order" SET status = ? WHERE id = ?',
                [$newStatus, $orderId]
            );
            $this->db->runQuery(
                'INSERT INTO order_status_history (order_id, old_status, new_status, changed_by)
                 VALUES (?, ?, ?, ?)',
                [$orderId, $order['status'], $newStatus, $changedBy]
            );
            $this->db->commit();

            return 'updated';
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public static function getAllowedStatusTransitions(): array
    {
        return [
            'draft' => ['cancelled'],
            'validated' => ['delivered', 'cancelled'],
            'delivered' => [],
            'cancelled' => [],
        ];
    }

    private function getStatusHistory(int $orderId): array
    {
        return $this->db->runQuery(
            'SELECT h.id, h.old_status, h.new_status, h.changed_at,
                    COALESCE(NULLIF(TRIM(COALESCE(u.prenom, \'\') || \' \' || COALESCE(u.nom, \'\')), \'\'), u.username) AS changed_by_name
             FROM order_status_history h
             LEFT JOIN user u ON u.id = h.changed_by
             WHERE h.order_id = ?
             ORDER BY h.changed_at ASC, h.id ASC',
            [$orderId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getLines(int $orderId): array
    {
        return $this->db->runQuery(
            'SELECT ol.id, ol.product_id, p.name AS product_name, p.image_path,
                    ol.quantity, ol.unit_price, ol.subtotal
             FROM "OrderLine" ol
             JOIN product p ON p.id = ol.product_id
             WHERE ol.order_id = ?
             ORDER BY ol.id',
            [$orderId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function recalculateTotal(int $orderId): void
    {
        $total = (float) $this->db->runQuery(
            'SELECT COALESCE(SUM(subtotal), 0) FROM "OrderLine" WHERE order_id = ?',
            [$orderId]
        )->fetchColumn();
        $this->db->runQuery(
            'UPDATE "Order" SET total_amount = ? WHERE id = ? AND status = \'draft\'',
            [round($total, 2), $orderId]
        );
    }
}
