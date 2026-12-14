<?php

namespace app\models;

use Flight;
use PDO;

class ServiceModel
{
    private $db;

    public function __construct()
    {
        $this->db = Flight::db();
    }

    public function getAllServices()
    {
        $sql = 'SELECT * FROM service WHERE deleted_at IS NULL ORDER BY id DESC';

        return $this->db
            ->runQuery($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPublishedServices(): array
    {
        return $this->db
            ->runQuery('SELECT * FROM service WHERE is_published = 1 AND deleted_at IS NULL ORDER BY id DESC')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getServicesPage(int $limit, int $offset): array
    {
        $sql = 'SELECT * FROM service WHERE is_published = 1 AND deleted_at IS NULL ORDER BY id DESC LIMIT ? OFFSET ?';

        return $this->db
            ->runQuery($sql, [$limit, $offset])
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countServices(): int
    {
        $sql = 'SELECT COUNT(*) AS count FROM service WHERE is_published = 1 AND deleted_at IS NULL';
        $result = $this->db->runQuery($sql)->fetch(PDO::FETCH_ASSOC);

        return (int) $result['count'];
    }

    public function getServiceById($id)
    {
        $sql = 'SELECT * FROM service WHERE id = ? AND is_published = 1 AND deleted_at IS NULL';

        return $this->db
            ->runQuery($sql, [$id])
            ->fetch(PDO::FETCH_ASSOC);
    }

    public function getServiceByIdForAdmin(int $id): ?array
    {
        $service = $this->db
            ->runQuery('SELECT * FROM service WHERE id = ? AND deleted_at IS NULL', [$id])
            ->fetch(PDO::FETCH_ASSOC);

        return $service ?: null;
    }

    public function createService(array $service): void
    {
        $this->db->runQuery(
            'INSERT INTO service (name, description, price, is_published, image_path) VALUES (?, ?, ?, ?, ?)',
            [$service['name'], $service['description'], $service['price'], $service['is_published'], $service['image_path']]
        );
    }

    public function updateService(int $id, array $service): bool
    {
        $statement = $this->db->runQuery(
            'UPDATE service SET name = ?, description = ?, price = ?, is_published = ?, image_path = ? WHERE id = ?',
            [$service['name'], $service['description'], $service['price'], $service['is_published'], $service['image_path'], $id]
        );

        return $statement->rowCount() > 0;
    }

    public function hasReferences(int $id): bool
    {
        $statement = $this->db->runQuery(
            'SELECT 1 WHERE EXISTS (SELECT 1 FROM appointment WHERE service_id = ?) OR EXISTS (SELECT 1 FROM invoice_detail WHERE service_id = ?) LIMIT 1',
            [$id, $id]
        );

        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function deleteIfUnused(int $id): bool
    {
        $statement = $this->db->runQuery(
            'UPDATE service SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM appointment WHERE service_id = service.id)
               AND NOT EXISTS (SELECT 1 FROM invoice_detail WHERE service_id = service.id)',
            [$id]
        );

        return $statement->rowCount() > 0;
    }

    public function purgeIfUnused(int $id): bool
    {
        $statement = $this->db->runQuery(
            'DELETE FROM service
             WHERE id = ? AND deleted_at IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM appointment WHERE service_id = service.id)
               AND NOT EXISTS (SELECT 1 FROM invoice_detail WHERE service_id = service.id)',
            [$id]
        );

        return $statement->rowCount() > 0;
    }

    public function getDeletedServices(): array
    {
        return $this->db
            ->runQuery(
                'SELECT id, name, deleted_at FROM service
                 WHERE deleted_at IS NOT NULL
                 ORDER BY deleted_at DESC'
            )
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restoreService(int $id): bool
    {
        $statement = $this->db->runQuery(
            'UPDATE service SET deleted_at = NULL
             WHERE id = ? AND deleted_at IS NOT NULL',
            [$id]
        );
        return $statement->rowCount() > 0;
    }
}
