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
        $sql = "SELECT * FROM service ORDER BY id DESC";

        return $this->db
            ->runQuery($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getServicesPage(int $limit, int $offset): array
    {
        $sql = "SELECT * FROM service ORDER BY id DESC LIMIT ? OFFSET ?";

        return $this->db
            ->runQuery($sql, [$limit, $offset])
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countServices(): int
    {
        $sql = "SELECT COUNT(*) AS count FROM service";
        $result = $this->db->runQuery($sql)->fetch(PDO::FETCH_ASSOC);

        return (int) $result['count'];
    }

    public function getServiceById($id)
    {
        $sql = "SELECT * FROM service WHERE id = ?";

        return $this->db
            ->runQuery($sql, [$id])
            ->fetch(PDO::FETCH_ASSOC);
    }
}
