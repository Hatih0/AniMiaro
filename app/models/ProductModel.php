<?php

namespace app\models;

use Flight;
use PDO;

class ProductModel
{
    public function getPublishedCategories(): array
    {
        return Flight::db()
            ->runQuery(
                'SELECT c.id, c.name, COUNT(p.id) AS product_count
                 FROM categorie_produit c
                 JOIN product p ON p.categorie_produit_id = c.id
                 WHERE p.is_published = 1
                 GROUP BY c.id, c.name
                 ORDER BY c.name'
            )
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPublishedProductsPage(int $limit, int $offset, ?int $categoryId = null): array
    {
        $categoryCondition = $categoryId === null ? '' : ' AND p.categorie_produit_id = ?';
        $parameters = $categoryId === null
            ? [$limit, $offset]
            : [$categoryId, $limit, $offset];

        return Flight::db()
            ->runQuery(
                'SELECT p.id, p.name, p.description, p.price, p.image_path,
                        c.id AS category_id, c.name AS category_name
                 FROM product p
                 JOIN categorie_produit c ON c.id = p.categorie_produit_id
                 WHERE p.is_published = 1' . $categoryCondition . '
                 ORDER BY c.name, p.name, p.id
                 LIMIT ? OFFSET ?',
                $parameters
            )
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countPublishedProducts(?int $categoryId = null): int
    {
        $sql = 'SELECT COUNT(*) AS count FROM product WHERE is_published = 1';
        $parameters = [];
        if ($categoryId !== null) {
            $sql .= ' AND categorie_produit_id = ?';
            $parameters[] = $categoryId;
        }

        $result = Flight::db()->runQuery($sql, $parameters)->fetch(PDO::FETCH_ASSOC);

        return (int) $result['count'];
    }
}
