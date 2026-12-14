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
            'SELECT COUNT(*) AS total FROM user u JOIN role r ON r.id = u.role_id WHERE r.name = ? AND u.deleted_at IS NULL',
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
        $statement = $this->db->runQuery('SELECT COUNT(*) AS total FROM service WHERE deleted_at IS NULL');

        return (int) $statement->fetch(PDO::FETCH_ASSOC)['total'];
    }

<<<<<<< HEAD
    public function getUsersByRole(string $role, array $filters = []): array
=======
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
>>>>>>> fitahiana3
    {
        $conditions = ['r.name = ?', 'u.deleted_at IS NULL'];
        $parameters = [$role];
        foreach (['q' => ['u.username', 'u.email', 'u.nom', 'u.prenom', 'u.telephone'], 'start_date' => ['date(u.created_at) >= ?'], 'end_date' => ['date(u.created_at) <= ?']] as $key => $fields) {
            $value = trim((string) ($filters[$key] ?? ''));
            if ($value === '') continue;
            if ($key === 'q') { $conditions[] = '(' . implode(' OR ', array_map(static fn ($field) => $field . ' LIKE ?', $fields)) . ')'; foreach ($fields as $_) $parameters[] = '%' . $value . '%'; }
            else { $conditions[] = $fields[0]; $parameters[] = $value; }
        }
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, u.email, u.nom, u.prenom, u.telephone, u.adresse, u.created_at FROM user u JOIN role r ON r.id = u.role_id WHERE ' . implode(' AND ', $conditions) . ' ORDER BY ' . $this->orderBy($filters['sort'] ?? '', ['name' => 'u.nom', 'username' => 'u.username', 'email' => 'u.email', 'created_at' => 'u.created_at'], $filters['dir'] ?? ''),
            $parameters
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllAppointments(array $filters = []): array
    {
        $conditions = [];
        $parameters = [];
        if (!empty($filters['q'])) { $conditions[] = '(a.motif LIKE ? OR an.name LIKE ? OR s.name LIKE ? OR c.username LIKE ? OR v.username LIKE ?)'; for ($i=0;$i<5;$i++) $parameters[] = '%' . $filters['q'] . '%'; }
        if (!empty($filters['status'])) { $conditions[] = 'a.status = ?'; $parameters[] = $filters['status']; }
        if (!empty($filters['start_date'])) { $conditions[] = 'date(a.appointment_date) >= ?'; $parameters[] = $filters['start_date']; }
        if (!empty($filters['end_date'])) { $conditions[] = 'date(a.appointment_date) <= ?'; $parameters[] = $filters['end_date']; }
        $statement = $this->db->runQuery(
            'SELECT a.id, a.appointment_date, a.status, a.motif, an.name AS animal_name, s.name AS service_name, c.username AS client_username, c.nom AS client_nom, c.prenom AS client_prenom, v.username AS veterinarian_username, v.nom AS veterinarian_nom, v.prenom AS veterinarian_prenom FROM appointment a JOIN user c ON c.id = a.user_id JOIN animal_client an ON an.id = a.animal_id JOIN service s ON s.id = a.service_id LEFT JOIN user v ON v.id = a.veterinarian_id' . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '') . ' ORDER BY ' . $this->orderBy($filters['sort'] ?? '', ['appointment_date' => 'a.appointment_date', 'status' => 'a.status', 'animal_name' => 'an.name', 'service_name' => 's.name', 'client_username' => 'c.username'], $filters['dir'] ?? 'desc') . ', a.id DESC',
            $parameters
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function orderBy(string $sort, array $allowed, string $direction): string
    {
        $column = $allowed[$sort] ?? reset($allowed);
        return $column . (strtolower($direction) === 'desc' ? ' DESC' : ' ASC');
    }

    public function findStaffByRole(int $userId, string $role): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT u.id, u.username, u.nom, u.prenom, r.name AS role FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ? AND r.name = ? AND u.deleted_at IS NULL',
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
            'UPDATE user SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND role_id = (SELECT id FROM role WHERE name = ?) AND deleted_at IS NULL',
            [$userId, $role]
        );

        return $statement->rowCount() > 0;
    }

    public function hasUserReferences(int $userId): bool
    {
        $statement = $this->db->runQuery(
            'SELECT 1 WHERE EXISTS (SELECT 1 FROM appointment WHERE user_id = ? OR veterinarian_id = ?) OR EXISTS (SELECT 1 FROM invoice WHERE client_id = ?) OR EXISTS (SELECT 1 FROM animal_client WHERE owner_id = ?) LIMIT 1',
            [$userId, $userId, $userId, $userId]
        );
        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function permanentlyDeleteUserByRole(int $userId, string $role): bool
    {
        $statement = $this->db->runQuery(
            'DELETE FROM user WHERE id = ? AND role_id = (SELECT id FROM role WHERE name = ?) AND deleted_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM appointment WHERE user_id = user.id OR veterinarian_id = user.id) AND NOT EXISTS (SELECT 1 FROM invoice WHERE client_id = user.id) AND NOT EXISTS (SELECT 1 FROM animal_client WHERE owner_id = user.id)',
            [$userId, $role]
        );
        return $statement->rowCount() > 0;
    }

    public function getArchivedItems(): array
    {
        return $this->db->runQuery(
            "SELECT 'user' AS entity, u.id, COALESCE(NULLIF(TRIM(COALESCE(u.prenom, '') || ' ' || COALESCE(u.nom, '')), ''), u.username) AS label, r.name AS category, u.deleted_at FROM user u JOIN role r ON r.id = u.role_id WHERE u.deleted_at IS NOT NULL UNION ALL SELECT 'service', id, name, 'service', deleted_at FROM service WHERE deleted_at IS NOT NULL UNION ALL SELECT 'animal', a.id, a.name || ' (' || COALESCE(u.username, 'compte archivé') || ')', 'animal', a.deleted_at FROM animal_client a LEFT JOIN user u ON u.id = a.owner_id WHERE a.deleted_at IS NOT NULL ORDER BY deleted_at DESC, label COLLATE NOCASE"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restoreArchivedItem(string $entity, int $id): bool
    {
        $tables = ['user' => 'user', 'service' => 'service', 'animal' => 'animal_client'];
        if (!isset($tables[$entity])) {
            return false;
        }
        $statement = $this->db->runQuery(
            'UPDATE ' . $tables[$entity] . ' SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL',
            [$id]
        );
        return $statement->rowCount() > 0;
    }

    public function permanentlyDeleteArchivedItem(string $entity, int $id): bool
    {
        $queries = [
            'user' => 'DELETE FROM user WHERE id = ? AND deleted_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM appointment WHERE user_id = user.id OR veterinarian_id = user.id) AND NOT EXISTS (SELECT 1 FROM invoice WHERE client_id = user.id) AND NOT EXISTS (SELECT 1 FROM animal_client WHERE owner_id = user.id)',
            'service' => 'DELETE FROM service WHERE id = ? AND deleted_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM appointment WHERE service_id = service.id) AND NOT EXISTS (SELECT 1 FROM invoice_detail WHERE service_id = service.id)',
            'animal' => 'DELETE FROM animal_client WHERE id = ? AND deleted_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM appointment WHERE animal_id = animal_client.id)',
        ];
        if (!isset($queries[$entity])) {
            return false;
        }
        if ($entity === 'user') {
            $archivedUser = $this->db->runQuery('SELECT role_id FROM user WHERE id = ? AND deleted_at IS NOT NULL', [$id])->fetch(PDO::FETCH_ASSOC);
            $adminRole = $this->db->runQuery("SELECT id FROM role WHERE name = 'admin'")->fetch(PDO::FETCH_ASSOC);
            if ($archivedUser && $adminRole && (int) $archivedUser['role_id'] === (int) $adminRole['id']) return false;
            $references = $this->hasUserReferences($id);
        } elseif ($entity === 'service') {
            $references = (bool) $this->db->runQuery(
                'SELECT 1 WHERE EXISTS (SELECT 1 FROM appointment WHERE service_id = ?) OR EXISTS (SELECT 1 FROM invoice_detail WHERE service_id = ?) LIMIT 1',
                [$id, $id]
            )->fetch(PDO::FETCH_ASSOC);
        } else {
            $references = (bool) $this->db->runQuery(
                'SELECT 1 FROM appointment WHERE animal_id = ? LIMIT 1', [$id]
            )->fetch(PDO::FETCH_ASSOC);
        }
        if ($references) return false;
        $statement = $this->db->runQuery($queries[$entity], [$id]);
        return $statement->rowCount() > 0;
    }
}
