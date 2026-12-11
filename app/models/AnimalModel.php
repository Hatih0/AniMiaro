<?php

namespace app\models;

use flight\database\PdoWrapper;
use PDO;

class AnimalModel
{
    private PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function getForOwner(int $ownerId): array
    {
        $statement = $this->db->runQuery(
            'SELECT id, name, species, age, sexe, poids, created_at FROM animal_client WHERE owner_id = ? AND deleted_at IS NULL ORDER BY id DESC',
            [$ownerId]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForOwner(int $animalId, int $ownerId): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT id, name, species, age, sexe, poids FROM animal_client WHERE id = ? AND owner_id = ? AND deleted_at IS NULL',
            [$animalId, $ownerId]
        );
        $animal = $statement->fetch(PDO::FETCH_ASSOC);

        return $animal ?: null;
    }

    public function createForOwner(int $ownerId, array $animal): void
    {
        $this->db->runQuery(
            'INSERT INTO animal_client (name, species, age, owner_id, sexe, poids) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $animal['name'],
                $animal['species'],
                $animal['age'],
                $ownerId,
                $animal['sexe'],
                $animal['poids'],
            ]
        );
    }

    public function updateForOwner(int $animalId, int $ownerId, array $animal): void
    {
        $this->db->runQuery(
            'UPDATE animal_client SET name = ?, species = ?, age = ?, sexe = ?, poids = ? WHERE id = ? AND owner_id = ?',
            [
                $animal['name'],
                $animal['species'],
                $animal['age'],
                $animal['sexe'],
                $animal['poids'],
                $animalId,
                $ownerId,
            ]
        );
    }

    public function hasAppointments(int $animalId): bool
    {
        $statement = $this->db->runQuery(
            'SELECT 1 FROM appointment WHERE animal_id = ? LIMIT 1',
            [$animalId]
        );

        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function deleteForOwner(int $animalId, int $ownerId): bool
    {
        $statement = $this->db->runQuery(
            'UPDATE animal_client SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND owner_id = ? AND deleted_at IS NULL',
            [$animalId, $ownerId]
        );

        return $statement->rowCount() > 0;
    }

    public function permanentlyDeleteForOwner(int $animalId, int $ownerId): bool
    {
        $statement = $this->db->runQuery(
            'DELETE FROM animal_client WHERE id = ? AND owner_id = ? AND NOT EXISTS (SELECT 1 FROM appointment WHERE appointment.animal_id = animal_client.id)',
            [$animalId, $ownerId]
        );
        return $statement->rowCount() > 0;
    }
}
