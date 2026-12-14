<?php

namespace app\models;

use Flight;
use PDO;

class ProductModel
{
    public function countProductsForAdmin(): int
    {
        $result = Flight::db()
            ->runQuery('SELECT COUNT(*) AS count FROM product WHERE deleted_at IS NULL')
            ->fetch(PDO::FETCH_ASSOC);

        return (int) $result['count'];
    }

    public function getAllProductsForAdmin(): array
    {
        return Flight::db()
            ->runQuery(
                'SELECT p.id, p.name, p.description, p.price, p.stock, p.image_path, p.is_published,
                        c.name AS category_name
                 FROM product p
                 JOIN categorie_produit c ON c.id = p.categorie_produit_id
                 WHERE p.deleted_at IS NULL
                 ORDER BY p.id DESC'
            )
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategories(): array
    {
        return Flight::db()
            ->runQuery('SELECT id, name FROM categorie_produit ORDER BY name')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProductByIdForAdmin(int $productId): ?array
    {
        $product = Flight::db()
            ->runQuery('SELECT * FROM product WHERE id = ? AND deleted_at IS NULL', [$productId])
            ->fetch(PDO::FETCH_ASSOC);

        return $product ?: null;
    }

    public function createProduct(array $product): void
    {
        Flight::db()->runQuery(
            'INSERT INTO product (name, description, price, stock, categorie_produit_id, image_path, is_published)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $product['name'],
                $product['description'],
                $product['price'],
                $product['stock'],
                $product['categorie_produit_id'],
                $product['image_path'],
                $product['is_published'],
            ]
        );
    }

    public function updateProduct(int $productId, array $product): bool
    {
        $statement = Flight::db()->runQuery(
            'UPDATE product
             SET name = ?, description = ?, price = ?, stock = ?, categorie_produit_id = ?, image_path = ?, is_published = ?
             WHERE id = ?',
            [
                $product['name'],
                $product['description'],
                $product['price'],
                $product['stock'],
                $product['categorie_produit_id'],
                $product['image_path'],
                $product['is_published'],
                $productId,
            ]
        );

        return $statement->rowCount() > 0 || $this->getProductByIdForAdmin($productId) !== null;
    }

    public function hasReferences(int $productId): bool
    {
        $statement = Flight::db()->runQuery(
            'SELECT 1
             WHERE EXISTS (SELECT 1 FROM invoice_detail WHERE product_id = ?)
                OR EXISTS (SELECT 1 FROM "OrderLine" WHERE product_id = ?)
             LIMIT 1',
            [$productId, $productId]
        );

        return (bool) $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function deleteIfUnused(int $productId): bool
    {
        $statement = Flight::db()->runQuery(
            'UPDATE product SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = ?
               AND deleted_at IS NULL
               AND NOT EXISTS (SELECT 1 FROM invoice_detail WHERE product_id = product.id)
               AND NOT EXISTS (SELECT 1 FROM "OrderLine" WHERE product_id = product.id)',
            [$productId]
        );

        return $statement->rowCount() > 0;
    }

    public function purgeIfUnused(int $productId): bool
    {
        $statement = Flight::db()->runQuery(
            'DELETE FROM product
             WHERE id = ? AND deleted_at IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM invoice_detail WHERE product_id = product.id)
               AND NOT EXISTS (SELECT 1 FROM "OrderLine" WHERE product_id = product.id)',
            [$productId]
        );

        return $statement->rowCount() > 0;
    }

    public function getDeletedProducts(): array
    {
        return Flight::db()
            ->runQuery(
                'SELECT p.id, p.name, p.deleted_at, c.name AS category_name
                 FROM product p
                 JOIN categorie_produit c ON c.id = p.categorie_produit_id
                 WHERE p.deleted_at IS NOT NULL
                 ORDER BY p.deleted_at DESC'
            )
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restoreProduct(int $productId): bool
    {
        $statement = Flight::db()->runQuery(
            'UPDATE product SET deleted_at = NULL
             WHERE id = ? AND deleted_at IS NOT NULL',
            [$productId]
        );
        return $statement->rowCount() > 0;
    }

    public function getPublishedProductById(int $productId): ?array
    {
        $product = Flight::db()
            ->runQuery(
                'SELECT p.id, p.name, p.description, p.price, p.image_path,
                        c.id AS category_id, c.name AS category_name
                 FROM product p
                 JOIN categorie_produit c ON c.id = p.categorie_produit_id
                 WHERE p.id = ? AND p.is_published = 1 AND p.deleted_at IS NULL',
                [$productId]
            )
            ->fetch(PDO::FETCH_ASSOC);

        return $product ?: null;
    }

    public function getPublishedCategories(): array
    {
        return Flight::db()
            ->runQuery(
                'SELECT c.id, c.name, COUNT(p.id) AS product_count
                 FROM categorie_produit c
                 JOIN product p ON p.categorie_produit_id = c.id
                 WHERE p.is_published = 1 AND p.deleted_at IS NULL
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
                 WHERE p.is_published = 1 AND p.deleted_at IS NULL' . $categoryCondition . '
                 ORDER BY c.name, p.name, p.id
                 LIMIT ? OFFSET ?',
                $parameters
            )
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countPublishedProducts(?int $categoryId = null): int
    {
        $sql = 'SELECT COUNT(*) AS count FROM product WHERE is_published = 1 AND deleted_at IS NULL';
        $parameters = [];
        if ($categoryId !== null) {
            $sql .= ' AND categorie_produit_id = ?';
            $parameters[] = $categoryId;
        }

        $result = Flight::db()->runQuery($sql, $parameters)->fetch(PDO::FETCH_ASSOC);

        return (int) $result['count'];
    }
}
