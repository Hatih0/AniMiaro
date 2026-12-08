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
            'SELECT id, name, species, age, sexe, poids FROM animal_client WHERE owner_id = ? ORDER BY id DESC',
            [$ownerId]
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findForOwner(int $animalId, int $ownerId): ?array
    {
        $statement = $this->db->runQuery(
            'SELECT id, name, species, age, sexe, poids FROM animal_client WHERE id = ? AND owner_id = ?',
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
}
