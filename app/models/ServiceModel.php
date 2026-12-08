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

    public function getServiceById($id)
    {
        $sql = "SELECT * FROM service WHERE id = ?";

        return $this->db
            ->runQuery($sql, [$id])
            ->fetch(PDO::FETCH_ASSOC);
    }
}
