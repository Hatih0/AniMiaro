<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sampleProducts = [
    ['Croquettes pour chien — 5 kg', 'Alimentation complète pour chien adulte.', 86000, 'Alimentation'],
    ['Croquettes pour chat — 2 kg', 'Alimentation équilibrée pour chat.', 48000, 'Alimentation'],
    ['Shampoing doux vétérinaire — 250 ml', 'Shampoing doux adapté aux peaux sensibles.', 22000, 'Hygiène'],
    ['Collier ajustable pour chien', 'Collier confortable et réglable pour les promenades.', 18000, 'Accessoires'],
    ['Laisse de promenade — 2 m', 'Laisse résistante pour les sorties quotidiennes.', 28000, 'Accessoires'],
    ['Complément vitamines chien et chat', 'Complément alimentaire pour soutenir la vitalité.', 35000, 'Santé et bien-être'],
];

$pdo->exec('PRAGMA foreign_keys = OFF');
$pdo->beginTransaction();
try {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS product (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            price NUMERIC NOT NULL CHECK (price >= 0),
            image_path TEXT,
            is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $detailInfo = $pdo->query('PRAGMA table_info(invoice_detail)')->fetchAll(PDO::FETCH_ASSOC);
    $serviceColumn = null;
    foreach ($detailInfo as $column) {
        if ($column['name'] === 'service_id') {
            $serviceColumn = $column;
            break;
        }
    }
    if ($serviceColumn === null) {
        throw new RuntimeException('La table invoice_detail ne contient pas la colonne service_id.');
    }

    $detailColumns = array_column($detailInfo, 'name');
    $needsRebuild = !in_array('product_id', $detailColumns, true)
        || (int) $serviceColumn['notnull'] === 1;

    if ($needsRebuild) {
        $appointmentSelect = in_array('appointment_id', $detailColumns, true)
            ? 'appointment_id'
            : 'NULL';

        $pdo->exec(
            'CREATE TABLE invoice_detail_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                invoice_id INTEGER NOT NULL,
                service_id INTEGER,
                product_id INTEGER,
                appointment_id INTEGER,
                quantity INTEGER NOT NULL DEFAULT 1,
                unit_price NUMERIC NOT NULL,
                subtotal NUMERIC NOT NULL,
                CHECK (
                    (service_id IS NOT NULL AND product_id IS NULL)
                    OR (service_id IS NULL AND product_id IS NOT NULL)
                ),
                CHECK (appointment_id IS NULL OR service_id IS NOT NULL),
                FOREIGN KEY (invoice_id) REFERENCES invoice(id),
                FOREIGN KEY (service_id) REFERENCES service(id),
                FOREIGN KEY (product_id) REFERENCES product(id),
                FOREIGN KEY (appointment_id) REFERENCES appointment(id)
            )'
        );
        $pdo->exec(
            'INSERT INTO invoice_detail_new
                (id, invoice_id, service_id, product_id, appointment_id, quantity, unit_price, subtotal)
             SELECT id, invoice_id, service_id, NULL, ' . $appointmentSelect . ', quantity, unit_price, subtotal
             FROM invoice_detail'
        );
        $pdo->exec('DROP TABLE invoice_detail');
        $pdo->exec('ALTER TABLE invoice_detail_new RENAME TO invoice_detail');
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM product')->fetchColumn() === 0) {
        $productColumns = $pdo->query('PRAGMA table_info(product)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (in_array('categorie_produit_id', $productColumns, true)) {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS categorie_produit (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name TEXT NOT NULL UNIQUE
                )'
            );
            $categoryNames = array_unique(array_column($sampleProducts, 3));
            $insertCategory = $pdo->prepare('INSERT OR IGNORE INTO categorie_produit (name) VALUES (?)');
            $getCategoryId = $pdo->prepare('SELECT id FROM categorie_produit WHERE name = ?');
            $insertProduct = $pdo->prepare(
                'INSERT INTO product (name, description, price, categorie_produit_id, is_published) VALUES (?, ?, ?, ?, 1)'
            );
            foreach ($categoryNames as $categoryName) {
                $insertCategory->execute([$categoryName]);
            }
            foreach ($sampleProducts as $product) {
                $getCategoryId->execute([$product[3]]);
                $categoryId = (int) $getCategoryId->fetchColumn();
                $insertProduct->execute([$product[0], $product[1], $product[2], $categoryId]);
            }
        } else {
            $insertProduct = $pdo->prepare(
                'INSERT INTO product (name, description, price, is_published) VALUES (?, ?, ?, 1)'
            );
            foreach ($sampleProducts as $product) {
                $insertProduct->execute([$product[0], $product[1], $product[2]]);
            }
        }
    }

    $pdo->exec(
        'CREATE UNIQUE INDEX IF NOT EXISTS invoice_detail_appointment_unique
         ON invoice_detail(appointment_id)
         WHERE appointment_id IS NOT NULL'
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS invoice_detail_product_idx
         ON invoice_detail(product_id)
         WHERE product_id IS NOT NULL'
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

echo 'Migration des produits et des lignes de facture terminée.' . PHP_EOL;
