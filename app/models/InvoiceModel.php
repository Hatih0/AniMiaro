<?php

namespace app\models;

use flight\database\PdoWrapper;
use PDO;
use Throwable;

class InvoiceModel
{
    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function searchClients(string $query): array
    {
        $term = '%' . $query . '%';

        return $this->db->runQuery(
            "SELECT client_type, id, full_name
             FROM (
                SELECT 'account' AS client_type, u.id,
                    COALESCE(NULLIF(TRIM(COALESCE(u.prenom, '') || ' ' || COALESCE(u.nom, '')), ''), u.username) AS full_name
                FROM user u
                JOIN role r ON r.id = u.role_id
                WHERE r.name = 'client' AND u.deleted_at IS NULL
                    AND COALESCE(NULLIF(TRIM(COALESCE(u.prenom, '') || ' ' || COALESCE(u.nom, '')), ''), u.username) LIKE ?
                UNION ALL
                SELECT 'partial' AS client_type, cp.id, cp.full_name
                FROM client_partielle cp
                WHERE cp.full_name LIKE ?
             ) matches
             ORDER BY full_name COLLATE NOCASE
             LIMIT 12",
            [$term, $term]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createPartialClient(string $fullName): ?array
    {
        $normalizedName = preg_replace('/\s+/u', ' ', trim($fullName));
        if (!is_string($normalizedName) || $normalizedName === '' || strlen($normalizedName) > 150) {
            return null;
        }

        $existing = $this->db->runQuery(
            'SELECT id, full_name FROM client_partielle WHERE full_name = ? COLLATE NOCASE ORDER BY id LIMIT 1',
            [$normalizedName]
        )->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            return [
                'id' => (int) $existing['id'],
                'client_type' => 'partial',
                'full_name' => $existing['full_name'],
            ];
        }

        $this->db->runQuery(
            'INSERT INTO client_partielle (full_name) VALUES (?)',
            [$normalizedName]
        );

        return [
            'id' => (int) $this->db->lastInsertId(),
            'client_type' => 'partial',
            'full_name' => $normalizedName,
        ];
    }

    public function getClientByKey(string $clientType, int $clientId): ?array
    {
        if ($clientType === 'account') {
            $client = $this->db->runQuery(
                "SELECT u.id, 'account' AS client_type,
                    COALESCE(NULLIF(TRIM(COALESCE(u.prenom, '') || ' ' || COALESCE(u.nom, '')), ''), u.username) AS full_name
                 FROM user u
                 JOIN role r ON r.id = u.role_id
                 WHERE u.id = ? AND r.name = 'client' AND u.deleted_at IS NULL",
                [$clientId]
            )->fetch(PDO::FETCH_ASSOC);
        } elseif ($clientType === 'partial') {
            $client = $this->db->runQuery(
                "SELECT id, 'partial' AS client_type, full_name FROM client_partielle WHERE id = ?",
                [$clientId]
            )->fetch(PDO::FETCH_ASSOC);
        } else {
            return null;
        }

        return $client ?: null;
    }

    public function getServices(): array
    {
        return $this->db->runQuery(
            'SELECT id, name, price FROM service WHERE deleted_at IS NULL ORDER BY name, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProducts(): array
    {
        return $this->db->runQuery(
            'SELECT id, name, price FROM product WHERE is_published = 1 ORDER BY name, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createInvoice(
        string $clientType,
        int $clientId,
        array $quantities,
        array $productQuantities = []
    ): ?int {
        if (!in_array($clientType, ['account', 'partial'], true) || ($quantities === [] && $productQuantities === [])) {
            return null;
        }

        $validatedServiceQuantities = $this->validateQuantities($quantities);
        $validatedProductQuantities = $this->validateQuantities($productQuantities);
        if ($validatedServiceQuantities === null || $validatedProductQuantities === null) {
            return null;
        }

        $this->db->beginTransaction();
        try {
            $client = $this->getClientByKey($clientType, $clientId);
            if ($client === null) {
                $this->db->rollBack();
                return null;
            }

<<<<<<< HEAD
            $serviceIds = array_keys($validatedQuantities);
            $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
            $services = $this->db->runQuery(
                'SELECT id, price FROM service WHERE deleted_at IS NULL AND id IN (' . $placeholders . ')',
                $serviceIds
            )->fetchAll(PDO::FETCH_ASSOC);
            if (count($services) !== count($validatedQuantities)) {
=======
            $services = $this->getPricedItems('service', $validatedServiceQuantities);
            $products = $this->getPricedItems('product', $validatedProductQuantities);
            if ($services === null || $products === null) {
>>>>>>> fitahiana3
                $this->db->rollBack();
                return null;
            }

            $reference = 'FAC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $accountId = $clientType === 'account' ? $clientId : null;
            $partialClientId = $clientType === 'partial' ? $clientId : null;
            $this->db->runQuery(
                "INSERT INTO invoice (reference, client_id, client_partielle_id, total_amount, status) VALUES (?, ?, ?, 0, 'impayee')",
                [$reference, $accountId, $partialClientId]
            );
            $invoiceId = (int) $this->db->lastInsertId();
            $total = 0.0;
            $lineItems = [];

            foreach ($services as $service) {
                $serviceId = (int) $service['id'];
                $lineItems[] = [
                    'service_id' => $serviceId,
                    'product_id' => null,
                    'quantity' => $validatedServiceQuantities[$serviceId],
                    'unit_price' => round((float) $service['price'], 2),
                ];
            }
            foreach ($products as $product) {
                $productId = (int) $product['id'];
                $lineItems[] = [
                    'service_id' => null,
                    'product_id' => $productId,
                    'quantity' => $validatedProductQuantities[$productId],
                    'unit_price' => round((float) $product['price'], 2),
                ];
            }

            foreach ($lineItems as $item) {
                $subtotal = round($item['unit_price'] * $item['quantity'], 2);
                $total = round($total + $subtotal, 2);
                $this->db->runQuery(
                    'INSERT INTO invoice_detail (invoice_id, service_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $invoiceId,
                        $item['service_id'],
                        $item['product_id'],
                        $item['quantity'],
                        $item['unit_price'],
                        $subtotal,
                    ]
                );
            }

            $this->db->runQuery(
                'UPDATE invoice SET total_amount = ? WHERE id = ?',
                [$total, $invoiceId]
            );
            $this->db->commit();

            return $invoiceId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function validateQuantities(array $quantities): ?array
    {
        $validated = [];
        foreach ($quantities as $itemId => $quantity) {
            $validItemId = filter_var($itemId, FILTER_VALIDATE_INT);
            $validQuantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if (
                $validItemId === false || $validItemId < 1
                || $validQuantity === false || $validQuantity < 1 || $validQuantity > 1000
            ) {
                return null;
            }
            $validated[(int) $validItemId] = (int) $validQuantity;
        }

        return $validated;
    }

    private function getPricedItems(string $table, array $quantities): ?array
    {
        if (!in_array($table, ['service', 'product'], true)) {
            throw new \InvalidArgumentException('Type d’article non autorisé.');
        }
        if ($quantities === []) {
            return [];
        }

        $itemIds = array_keys($quantities);
        $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
        $where = $table === 'product'
            ? ' WHERE is_published = 1 AND id IN (' . $placeholders . ')'
            : ' WHERE id IN (' . $placeholders . ')';
        $items = $this->db->runQuery(
            'SELECT id, price FROM ' . $table . $where,
            $itemIds
        )->fetchAll(PDO::FETCH_ASSOC);

        return count($items) === count($quantities) ? $items : null;
    }

    public function getUnbilledAppointments(): array
    {
        return $this->db->runQuery(
            "SELECT a.id, a.appointment_date, an.name AS animal_name, s.name AS service_name, s.price,
                    COALESCE(NULLIF(TRIM(COALESCE(c.prenom, '') || ' ' || COALESCE(c.nom, '')), ''), c.username) AS client_name
             FROM appointment a
             JOIN user c ON c.id = a.user_id
             JOIN role r ON r.id = c.role_id AND r.name = 'client'
             JOIN animal_client an ON an.id = a.animal_id
             JOIN service s ON s.id = a.service_id
             WHERE a.status = 'termine'
                AND NOT EXISTS (SELECT 1 FROM invoice_detail d WHERE d.appointment_id = a.id)
             ORDER BY a.appointment_date DESC, a.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createInvoiceFromAppointment(int $appointmentId): ?int
    {
        $this->db->beginTransaction();
        try {
            $appointment = $this->db->runQuery(
                "SELECT a.user_id, a.service_id, s.price
                 FROM appointment a
                 JOIN user c ON c.id = a.user_id
                 JOIN role r ON r.id = c.role_id AND r.name = 'client'
                 JOIN service s ON s.id = a.service_id
                 WHERE a.id = ? AND a.status = 'termine'
                    AND NOT EXISTS (SELECT 1 FROM invoice_detail d WHERE d.appointment_id = a.id)",
                [$appointmentId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$appointment) {
                $this->db->rollBack();
                return null;
            }

            $unitPrice = round((float) $appointment['price'], 2);
            $reference = 'FAC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $this->db->runQuery(
                "INSERT INTO invoice (reference, client_id, client_partielle_id, total_amount, status) VALUES (?, ?, NULL, ?, 'impayee')",
                [$reference, (int) $appointment['user_id'], $unitPrice]
            );
            $invoiceId = (int) $this->db->lastInsertId();
            $this->db->runQuery(
                'INSERT INTO invoice_detail (invoice_id, service_id, product_id, appointment_id, quantity, unit_price, subtotal) VALUES (?, ?, NULL, ?, 1, ?, ?)',
                [$invoiceId, (int) $appointment['service_id'], $appointmentId, $unitPrice, $unitPrice]
            );
            $this->db->commit();

            return $invoiceId;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function getInvoices(array $filters): array
    {
        $conditions = [];
        $parameters = [];

        if (!empty($filters['start_date'])) {
            $conditions[] = 'date(i.invoice_date) >= ?';
            $parameters[] = $filters['start_date'];
        }
        if (!empty($filters['end_date'])) {
            $conditions[] = 'date(i.invoice_date) <= ?';
            $parameters[] = $filters['end_date'];
        }
        if (!empty($filters['client_id']) && ($filters['client_type'] ?? '') === 'account') {
            $conditions[] = 'i.client_id = ?';
            $parameters[] = $filters['client_id'];
        } elseif (!empty($filters['client_id']) && ($filters['client_type'] ?? '') === 'partial') {
            $conditions[] = 'i.client_partielle_id = ?';
            $parameters[] = $filters['client_id'];
        }
        if (($filters['payment_status'] ?? 'all') === 'paid') {
            $conditions[] = "i.status <> 'annulee'";
            $conditions[] = '(i.total_amount <= 0 OR COALESCE(pay.paid_amount, 0) >= i.total_amount)';
        } elseif (($filters['payment_status'] ?? 'all') === 'unpaid') {
            $conditions[] = "i.status <> 'annulee'";
            $conditions[] = 'COALESCE(pay.paid_amount, 0) < i.total_amount';
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $sql = "SELECT i.id, i.reference, i.invoice_date, i.total_amount, i.client_id, i.client_partielle_id,
                    COALESCE(NULLIF(TRIM(COALESCE(c.prenom, '') || ' ' || COALESCE(c.nom, '')), ''), c.username, cp.full_name) AS client_name,
                    COALESCE(pay.paid_amount, 0) AS paid_amount,
                    CASE WHEN i.status = 'annulee' THEN 0
                        ELSE MAX(i.total_amount - COALESCE(pay.paid_amount, 0), 0)
                    END AS remaining_amount,
                    CASE
                        WHEN i.status = 'annulee' THEN 'annulee'
                        WHEN i.total_amount <= 0 OR COALESCE(pay.paid_amount, 0) >= i.total_amount THEN 'payee'
                        WHEN COALESCE(pay.paid_amount, 0) > 0 THEN 'partielle'
                        ELSE 'impayee'
                    END AS payment_status,
                    COALESCE(details.service_summary, '') AS service_summary
                FROM invoice i
                LEFT JOIN user c ON c.id = i.client_id
                LEFT JOIN client_partielle cp ON cp.id = i.client_partielle_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS paid_amount
                    FROM payment_mere
                    GROUP BY invoice_id
                ) pay ON pay.invoice_id = i.id
                LEFT JOIN (
                    SELECT d.invoice_id,
                        GROUP_CONCAT(
                            CASE
                                WHEN d.product_id IS NOT NULL THEN 'Produit : ' || p.name
                                ELSE s.name
                            END || ' × ' || d.quantity,
                            ', '
                        ) AS service_summary
                    FROM invoice_detail d
                    LEFT JOIN service s ON s.id = d.service_id
                    LEFT JOIN product p ON p.id = d.product_id
                    GROUP BY d.invoice_id
                ) details ON details.invoice_id = i.id
                $where
                ORDER BY i.invoice_date DESC, i.id DESC";

        return $this->db->runQuery($sql, $parameters)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getInvoice(int $invoiceId): ?array
    {
        $invoice = $this->db->runQuery(
            "SELECT i.id, i.reference, i.invoice_date, i.total_amount, i.client_id, i.client_partielle_id,
                    COALESCE(NULLIF(TRIM(COALESCE(c.prenom, '') || ' ' || COALESCE(c.nom, '')), ''), c.username, cp.full_name) AS client_name,
                    COALESCE(pay.paid_amount, 0) AS paid_amount,
                    CASE WHEN i.status = 'annulee' THEN 0
                        ELSE MAX(i.total_amount - COALESCE(pay.paid_amount, 0), 0)
                    END AS remaining_amount,
                    CASE
                        WHEN i.status = 'annulee' THEN 'annulee'
                        WHEN i.total_amount <= 0 OR COALESCE(pay.paid_amount, 0) >= i.total_amount THEN 'payee'
                        WHEN COALESCE(pay.paid_amount, 0) > 0 THEN 'partielle'
                        ELSE 'impayee'
                    END AS payment_status
                FROM invoice i
                LEFT JOIN user c ON c.id = i.client_id
                LEFT JOIN client_partielle cp ON cp.id = i.client_partielle_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS paid_amount
                    FROM payment_mere
                    GROUP BY invoice_id
                ) pay ON pay.invoice_id = i.id
                WHERE i.id = ?",
            [$invoiceId]
        )->fetch(PDO::FETCH_ASSOC);

        if (!$invoice) {
            return null;
        }

        $invoice['items'] = $this->db->runQuery(
            "SELECT d.quantity, d.unit_price, d.subtotal,
                    COALESCE(s.name, p.name) AS item_name,
                    CASE WHEN d.product_id IS NOT NULL THEN 'Produit' ELSE 'Service' END AS item_type
             FROM invoice_detail d
             LEFT JOIN service s ON s.id = d.service_id
             LEFT JOIN product p ON p.id = d.product_id
             WHERE d.invoice_id = ?
             ORDER BY d.id",
            [$invoiceId]
        )->fetchAll(PDO::FETCH_ASSOC);
        $invoice['payments'] = $this->db->runQuery(
            'SELECT amount, payment_date, payment_method FROM payment_mere WHERE invoice_id = ? ORDER BY payment_date DESC, id DESC',
            [$invoiceId]
        )->fetchAll(PDO::FETCH_ASSOC);

        return $invoice;
    }

    public function recordPayment(int $invoiceId, float $amount, ?string $paymentMethod): bool
    {
        if (!is_finite($amount) || $amount <= 0 || !in_array($paymentMethod, [null, 'especes', 'mobile_money', 'carte', 'virement'], true)) {
            return false;
        }

        $amount = round($amount, 2);
        $this->db->beginTransaction();
        try {
            $invoice = $this->db->runQuery(
                'SELECT i.total_amount, i.status, COALESCE(SUM(p.amount), 0) AS paid_amount
                 FROM invoice i
                 LEFT JOIN payment_mere p ON p.invoice_id = i.id
                 WHERE i.id = ?
                 GROUP BY i.id',
                [$invoiceId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$invoice || $invoice['status'] === 'annulee') {
                $this->db->rollBack();
                return false;
            }

            $remaining = round((float) $invoice['total_amount'] - (float) $invoice['paid_amount'], 2);
            if ($amount > $remaining || $remaining <= 0) {
                $this->db->rollBack();
                return false;
            }

            $this->db->runQuery(
                'INSERT INTO payment_mere (invoice_id, amount, payment_method) VALUES (?, ?, ?)',
                [$invoiceId, $amount, $paymentMethod]
            );
            $newPaidAmount = round((float) $invoice['paid_amount'] + $amount, 2);
            $status = $newPaidAmount >= (float) $invoice['total_amount'] ? 'payee' : 'partielle';
            $this->db->runQuery(
                'UPDATE invoice SET status = ? WHERE id = ?',
                [$status, $invoiceId]
            );
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function getFinancialSummary(): array
    {
        return $this->db->runQuery(
            'SELECT COALESCE(SUM(COALESCE(pay.paid_amount, 0)), 0) AS collected_revenue,
                    COALESCE(SUM(MAX(i.total_amount - COALESCE(pay.paid_amount, 0), 0)), 0) AS outstanding_amount
             FROM invoice i
             LEFT JOIN (
                SELECT invoice_id, SUM(amount) AS paid_amount
                FROM payment_mere
                GROUP BY invoice_id
             ) pay ON pay.invoice_id = i.id
             WHERE i.status <> \'annulee\''
        )->fetch(PDO::FETCH_ASSOC);
    }
}
