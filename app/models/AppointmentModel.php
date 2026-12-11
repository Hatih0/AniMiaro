<?php

namespace app\models;

use flight\database\PdoWrapper;
use PDO;

class AppointmentModel
{
    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function getAnimalsForOwner(int $ownerId): array
    {
        $statement = $this->db->runQuery(
            'SELECT id, name, species FROM animal_client WHERE owner_id = ? AND deleted_at IS NULL ORDER BY name',
            [$ownerId]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVeterinarians(): array
    {
        $statement = $this->db->runQuery(
            "SELECT u.id, u.username, u.nom, u.prenom FROM user u JOIN role r ON r.id = u.role_id WHERE r.name = 'veterinaire' AND u.deleted_at IS NULL ORDER BY u.nom, u.prenom"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getServices(): array
    {
        $statement = $this->db->runQuery(
            'SELECT id, name, description, price FROM service WHERE is_published = 1 AND deleted_at IS NULL ORDER BY name'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isVeterinarian(int $userId): bool
    {
        $statement = $this->db->runQuery(
            "SELECT 1 FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ? AND r.name = 'veterinaire' AND u.deleted_at IS NULL",
            [$userId]
        );

        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function serviceExists(int $serviceId): bool
    {
        $statement = $this->db->runQuery(
            'SELECT 1 FROM service WHERE id = ? AND is_published = 1 AND deleted_at IS NULL',
            [$serviceId]
        );

        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function createRequest(
        int $clientId,
        int $animalId,
        int $veterinarianId,
        int $serviceId,
        string $appointmentDate,
        ?string $motif
    ): void {
        $this->db->runQuery(
            "INSERT INTO appointment (user_id, animal_id, veterinarian_id, service_id, appointment_date, status, motif) VALUES (?, ?, ?, ?, ?, 'en_attente', ?)",
            [$clientId, $animalId, $veterinarianId, $serviceId, $appointmentDate, $motif]
        );
    }

    public function getForClient(int $clientId): array
    {
        $statement = $this->db->runQuery(
            'SELECT a.id, a.appointment_date, a.status, a.motif, an.name AS animal_name, s.name AS service_name, v.nom AS veterinarian_nom, v.prenom AS veterinarian_prenom FROM appointment a JOIN animal_client an ON an.id = a.animal_id JOIN service s ON s.id = a.service_id LEFT JOIN user v ON v.id = a.veterinarian_id WHERE a.user_id = ? ORDER BY a.appointment_date DESC, a.id DESC',
            [$clientId]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getForVeterinarian(int $veterinarianId): array
    {
        $statement = $this->db->runQuery(
            'SELECT a.id, a.appointment_date, a.status, a.motif, an.name AS animal_name, an.species AS animal_species, s.name AS service_name, c.username AS client_username, c.nom AS client_nom, c.prenom AS client_prenom, c.telephone AS client_telephone FROM appointment a JOIN animal_client an ON an.id = a.animal_id JOIN service s ON s.id = a.service_id JOIN user c ON c.id = a.user_id WHERE a.veterinarian_id = ? ORDER BY CASE WHEN a.status = \'en_attente\' THEN 0 ELSE 1 END, a.appointment_date ASC',
            [$veterinarianId]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function acceptForVeterinarian(int $appointmentId, int $veterinarianId): bool
    {
        $statement = $this->db->runQuery(
            "UPDATE appointment SET status = 'planifie' WHERE id = ? AND veterinarian_id = ? AND status = 'en_attente'",
            [$appointmentId, $veterinarianId]
        );

        return $statement->rowCount() > 0;
    }
}
