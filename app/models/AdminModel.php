<?php

namespace app\models;

use flight\database\PdoWrapper;
use PDO;

class AdminModel
{
    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function countUsersByRole(string $role): int
    {
        $statement = $this->db->runQuery(
            'SELECT COUNT(*) AS total FROM user u JOIN role r ON r.id = u.role_id WHERE r.name = ?',
            [$role]
        );

        return (int) $statement->fetch(PDO::FETCH_ASSOC)['total'];
    }

    public function countAppointments(): int
    {
        $statement = $this->db->runQuery('SELECT COUNT(*) AS total FROM appointment');

        return (int) $statement->fetch(PDO::FETCH_ASSOC)['total'];
    }

    public function countServices(): int
    {
        $statement = $this->db->runQuery('SELECT COUNT(*) AS total FROM service');

        return (int) $statement->fetch(PDO::FETCH_ASSOC)['total'];
    }

    public function getDashboardAlerts(): array
    {
        $lowStock = $this->db->runQuery(
            'SELECT id, name, stock
             FROM product
             WHERE deleted_at IS NULL AND is_published = 1 AND stock <= 5
             ORDER BY stock ASC, name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $lateOrders = $this->db->runQuery(
            'SELECT o.id, o.created_at, o.status,
                    COALESCE(NULLIF(TRIM(COALESCE(u.prenom, \'\') || \' \' || COALESCE(u.nom, \'\')), \'\'), u.username) AS client_name
             FROM "Order" o
             JOIN user u ON u.id = o.client_id
             WHERE o.status = \'validated\'
               AND datetime(o.created_at) < datetime(\'now\', \'-7 days\')
             ORDER BY o.created_at ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'low_stock' => $lowStock,
            'late_orders' => $lateOrders,
        ];
    }

    public function getDashboardAnalytics(string $today, string $startDate, string $endDate): array
    {
        $rows = $this->db->runQuery(
            'WITH RECURSIVE calendar(day) AS (
                SELECT date(?)
                UNION ALL
                SELECT date(day, \'+1 day\') FROM calendar WHERE day < date(?)
            ),
            payments_by_invoice AS (
                SELECT invoice_id, SUM(amount) AS paid_amount
                FROM payment_mere
                GROUP BY invoice_id
            ),
            revenue_by_day AS (
                SELECT date(i.invoice_date) AS day, SUM(COALESCE(p.paid_amount, 0)) AS collected_revenue
                FROM invoice i
                LEFT JOIN payments_by_invoice p ON p.invoice_id = i.id
                WHERE i.status <> \'annulee\'
                    AND date(i.invoice_date) BETWEEN date(?) AND date(?)
                GROUP BY date(i.invoice_date)
            )
            SELECT calendar.day,
                   COALESCE(revenue_by_day.collected_revenue, 0) AS collected_revenue,
                   (SELECT COUNT(*) FROM "Order" WHERE date(created_at) = date(?)) AS orders_today,
                   (SELECT COUNT(*) FROM "Order" WHERE status = \'validated\') AS pending_orders,
                   (SELECT COALESCE(SUM(COALESCE(p.paid_amount, 0)), 0)
                    FROM invoice i
                    LEFT JOIN payments_by_invoice p ON p.invoice_id = i.id
                    WHERE i.status <> \'annulee\'
                        AND date(i.invoice_date) BETWEEN date(?) AND date(?)
                   ) AS period_revenue
            FROM calendar
            LEFT JOIN revenue_by_day ON revenue_by_day.day = calendar.day
            ORDER BY calendar.day',
            [
                $startDate,
                $endDate,
                $startDate,
                $endDate,
                $today,
                $startDate,
                $endDate,
            ]
        )->fetchAll(PDO::FETCH_ASSOC);

        $summary = $rows[0] ?? [];

        return [
            'orders_today' => (int) ($summary['orders_today'] ?? 0),
            'pending_orders' => (int) ($summary['pending_orders'] ?? 0),
            'period_revenue' => (float) ($summary['period_revenue'] ?? 0),
            'daily' => array_map(
                static fn (array $row): array => [
                    'day' => $row['day'],
                    'collected_revenue' => (float) $row['collected_revenue'],
                ],
                $rows
            ),
        ];
    }

    public function getUsersByRole(string $role): array
    {
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, u.email, u.nom, u.prenom, u.telephone, u.adresse, u.created_at FROM user u JOIN role r ON r.id = u.role_id WHERE r.name = ? ORDER BY u.nom, u.prenom, u.id',
            [$role]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllAppointments(): array
    {
        $statement = $this->db->runQuery(
            'SELECT a.id, a.appointment_date, a.status, a.motif, an.name AS animal_name, s.name AS service_name, c.username AS client_username, c.nom AS client_nom, c.prenom AS client_prenom, v.username AS veterinarian_username, v.nom AS veterinarian_nom, v.prenom AS veterinarian_prenom FROM appointment a JOIN user c ON c.id = a.user_id JOIN animal_client an ON an.id = a.animal_id JOIN service s ON s.id = a.service_id LEFT JOIN user v ON v.id = a.veterinarian_id ORDER BY a.appointment_date DESC, a.id DESC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findStaffByRole(int $userId, string $role): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, u.nom, u.prenom, r.name AS role FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ? AND r.name = ?',
            [$userId, $role]
        );
        $person = $statement->fetch(PDO::FETCH_ASSOC);

        return $person ?: null;
    }

    public function hasAssignedAppointments(int $veterinarianId): bool
    {
        $statement = $this->db->runQuery(
            'SELECT 1 FROM appointment WHERE veterinarian_id = ? LIMIT 1',
            [$veterinarianId]
        );

        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function deleteStaffByRole(int $userId, string $role): bool
    {
        $statement = $this->db->runQuery(
            'DELETE FROM user WHERE id = ? AND role_id = (SELECT id FROM role WHERE name = ?) AND NOT EXISTS (SELECT 1 FROM appointment WHERE veterinarian_id = user.id)',
            [$userId, $role]
        );

        return $statement->rowCount() > 0;
    }

    public function getRoleForUser(int $userId): ?string
    {
        $row = $this->db->runQuery('SELECT r.name FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ?', [$userId])->fetch();
        return $row['name'] ?? null;
    }

    public function changeStaffRole(int $userId, string $oldRole, string $newRole): bool
    {
        if (!in_array($oldRole, ['veterinaire', 'secretaire', 'stagiaire'], true)
            || !in_array($newRole, ['veterinaire', 'secretaire', 'stagiaire'], true)
            || $oldRole === $newRole) {
            return false;
        }
        $statement = $this->db->runQuery(
            'UPDATE user
             SET role_id = (SELECT id FROM role WHERE name = ?)
             WHERE id = ? AND role_id = (SELECT id FROM role WHERE name = ?)',
            [$newRole, $userId, $oldRole]
        );

        return $statement->rowCount() > 0;
    }
}
