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
}
