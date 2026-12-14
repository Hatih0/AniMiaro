<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$categoryNames = [
    'Alimentation',
    'Hygiène',
    'Accessoires',
    'Santé et bien-être',
    'Autres',
];

$pdo->exec('PRAGMA foreign_keys = OFF');
$pdo->beginTransaction();
try {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS categorie_produit (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE
        )'
    );

    $insertCategory = $pdo->prepare('INSERT OR IGNORE INTO categorie_produit (name) VALUES (?)');
    foreach ($categoryNames as $categoryName) {
        $insertCategory->execute([$categoryName]);
    }

    $categoryIds = [];
    $getCategoryId = $pdo->prepare('SELECT id FROM categorie_produit WHERE name = ?');
    foreach ($categoryNames as $categoryName) {
        $getCategoryId->execute([$categoryName]);
        $categoryIds[$categoryName] = (int) $getCategoryId->fetchColumn();
    }

    $productColumns = $pdo->query('PRAGMA table_info(product)')->fetchAll(PDO::FETCH_ASSOC);
    if ($productColumns === []) {
        throw new RuntimeException('La table product est absente. Exécutez d’abord la migration des produits.');
    }

    $categoryColumnExists = false;
    foreach ($productColumns as $column) {
        if ($column['name'] === 'categorie_produit_id') {
            $categoryColumnExists = true;
            break;
        }
    }

    if (!$categoryColumnExists) {
        $pdo->exec(
            'ALTER TABLE product
             ADD COLUMN categorie_produit_id INTEGER REFERENCES categorie_produit(id)'
        );
    }

    $foodId = $categoryIds['Alimentation'];
    $hygieneId = $categoryIds['Hygiène'];
    $accessoryId = $categoryIds['Accessoires'];
    $healthId = $categoryIds['Santé et bien-être'];
    $otherId = $categoryIds['Autres'];
    $pdo->exec(
        'UPDATE product
         SET categorie_produit_id = CASE
            WHEN name LIKE \'%croquettes%\' THEN ' . $foodId . '
            WHEN name LIKE \'%shampoing%\' THEN ' . $hygieneId . '
            WHEN name LIKE \'%collier%\' OR name LIKE \'%laisse%\' THEN ' . $accessoryId . '
            WHEN name LIKE \'%vitamine%\' THEN ' . $healthId . '
            ELSE ' . $otherId . '
         END
         WHERE categorie_produit_id IS NULL'
    );

    if ((int) $pdo->query('SELECT COUNT(*) FROM product WHERE categorie_produit_id IS NULL')->fetchColumn() > 0) {
        throw new RuntimeException('Certains produits n’ont pas pu être classés.');
    }

    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS product_category_published_idx
         ON product(categorie_produit_id, is_published)'
    );
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $pdo->exec('PRAGMA foreign_keys = ON');
    throw $exception;
}

$pdo->exec('PRAGMA foreign_keys = ON');
$foreignKeyErrors = $pdo->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);
if ($foreignKeyErrors !== []) {
    throw new RuntimeException('La migration a détecté des références étrangères invalides.');
}

echo 'Migration des catégories de produits terminée.' . PHP_EOL;
