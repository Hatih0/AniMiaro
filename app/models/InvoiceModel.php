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

    public function getClients(): array
    {
        return $this->db->runQuery(
            "SELECT u.id, u.username, u.nom, u.prenom FROM user u JOIN role r ON r.id = u.role_id WHERE r.name = 'client' ORDER BY u.nom, u.prenom, u.id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getServices(): array
    {
        return $this->db->runQuery(
            'SELECT id, name, price FROM service ORDER BY name, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createInvoice(int $clientId, array $quantities): ?int
    {
        if ($quantities === []) {
            return null;
        }

        $validatedQuantities = [];
        foreach ($quantities as $serviceId => $quantity) {
            $validServiceId = filter_var($serviceId, FILTER_VALIDATE_INT);
            $validQuantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($validServiceId === false || $validServiceId < 1 || $validQuantity === false || $validQuantity < 1 || $validQuantity > 1000) {
                return null;
            }
            $validatedQuantities[(int) $validServiceId] = (int) $validQuantity;
        }

        $this->db->beginTransaction();
        try {
            $client = $this->db->runQuery(
                "SELECT 1 FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ? AND r.name = 'client'",
                [$clientId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$client) {
                $this->db->rollBack();
                return null;
            }

            $serviceIds = array_keys($validatedQuantities);
            $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
            $services = $this->db->runQuery(
                'SELECT id, price FROM service WHERE id IN (' . $placeholders . ')',
                $serviceIds
            )->fetchAll(PDO::FETCH_ASSOC);
            if (count($services) !== count($validatedQuantities)) {
                $this->db->rollBack();
                return null;
            }

            $reference = 'FAC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $this->db->runQuery(
                "INSERT INTO invoice (reference, client_id, total_amount, status) VALUES (?, ?, 0, 'impayee')",
                [$reference, $clientId]
            );
            $invoiceId = (int) $this->db->lastInsertId();
            $total = 0.0;

            foreach ($services as $service) {
                $serviceId = (int) $service['id'];
                $quantity = $validatedQuantities[$serviceId];
                $unitPrice = round((float) $service['price'], 2);
                $subtotal = round($unitPrice * $quantity, 2);
                $total = round($total + $subtotal, 2);

                $this->db->runQuery(
                    'INSERT INTO invoice_detail (invoice_id, service_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)',
                    [$invoiceId, $serviceId, $quantity, $unitPrice, $subtotal]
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
        if (!empty($filters['client_id'])) {
            $conditions[] = 'i.client_id = ?';
            $parameters[] = $filters['client_id'];
        }
        if (($filters['payment_status'] ?? 'all') === 'paid') {
            $conditions[] = '(i.total_amount <= 0 OR COALESCE(pay.paid_amount, 0) >= i.total_amount)';
        } elseif (($filters['payment_status'] ?? 'all') === 'unpaid') {
            $conditions[] = 'COALESCE(pay.paid_amount, 0) < i.total_amount';
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $sql = "SELECT i.id, i.reference, i.invoice_date, i.total_amount, i.status AS stored_status, i.client_id,
                    COALESCE(NULLIF(TRIM(COALESCE(c.prenom, '') || ' ' || COALESCE(c.nom, '')), ''), c.username) AS client_name,
                    COALESCE(pay.paid_amount, 0) AS paid_amount,
                    MAX(i.total_amount - COALESCE(pay.paid_amount, 0), 0) AS remaining_amount,
                    CASE
                        WHEN i.total_amount <= 0 OR COALESCE(pay.paid_amount, 0) >= i.total_amount THEN 'payee'
                        WHEN COALESCE(pay.paid_amount, 0) > 0 THEN 'partielle'
                        ELSE 'impayee'
                    END AS payment_status,
                    COALESCE(details.service_summary, '') AS service_summary
                FROM invoice i
                JOIN user c ON c.id = i.client_id
                LEFT JOIN (
                    SELECT invoice_id, SUM(amount) AS paid_amount
                    FROM payment_mere
                    GROUP BY invoice_id
                ) pay ON pay.invoice_id = i.id
                LEFT JOIN (
                    SELECT d.invoice_id, GROUP_CONCAT(s.name || ' × ' || d.quantity, ', ') AS service_summary
                    FROM invoice_detail d
                    JOIN service s ON s.id = d.service_id
                    GROUP BY d.invoice_id
                ) details ON details.invoice_id = i.id
                $where
                ORDER BY i.invoice_date DESC, i.id DESC";

        return $this->db->runQuery($sql, $parameters)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getInvoice(int $invoiceId): ?array
    {
        $invoice = $this->db->runQuery(
            "SELECT i.id, i.reference, i.invoice_date, i.total_amount, i.client_id,
                    COALESCE(NULLIF(TRIM(COALESCE(c.prenom, '') || ' ' || COALESCE(c.nom, '')), ''), c.username) AS client_name,
                    COALESCE(pay.paid_amount, 0) AS paid_amount,
                    MAX(i.total_amount - COALESCE(pay.paid_amount, 0), 0) AS remaining_amount,
                    CASE
                        WHEN i.total_amount <= 0 OR COALESCE(pay.paid_amount, 0) >= i.total_amount THEN 'payee'
                        WHEN COALESCE(pay.paid_amount, 0) > 0 THEN 'partielle'
                        ELSE 'impayee'
                    END AS payment_status
                FROM invoice i
                JOIN user c ON c.id = i.client_id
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
            'SELECT d.quantity, d.unit_price, d.subtotal, s.name AS service_name FROM invoice_detail d JOIN service s ON s.id = d.service_id WHERE d.invoice_id = ? ORDER BY d.id',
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
                'SELECT i.total_amount, COALESCE(SUM(p.amount), 0) AS paid_amount FROM invoice i LEFT JOIN payment_mere p ON p.invoice_id = i.id WHERE i.id = ? GROUP BY i.id',
                [$invoiceId]
            )->fetch(PDO::FETCH_ASSOC);
            if (!$invoice) {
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
             ) pay ON pay.invoice_id = i.id'
        )->fetch(PDO::FETCH_ASSOC);
    }
}
