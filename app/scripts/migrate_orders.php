<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$pdo->beginTransaction();
try {
    $requiredTables = ['user', 'product', 'invoice', 'invoice_detail', 'payment_mere'];
    $existingTables = $pdo->query(
        "SELECT name FROM sqlite_master WHERE type = 'table'"
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($requiredTables as $tableName) {
        if (!in_array($tableName, $existingTables, true)) {
            throw new RuntimeException('La table ' . $tableName . ' est absente. Exécutez d’abord les migrations précédentes.');
        }
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS "Order" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER NOT NULL,
            invoice_id INTEGER UNIQUE,
            status TEXT NOT NULL DEFAULT \'draft\'
                CHECK (status IN (\'draft\', \'validated\', \'delivered\', \'cancelled\')),
            total_amount NUMERIC NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES user(id),
            FOREIGN KEY (invoice_id) REFERENCES invoice(id)
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS "OrderLine" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            quantity INTEGER NOT NULL CHECK (quantity BETWEEN 1 AND 1000),
            unit_price NUMERIC NOT NULL CHECK (unit_price >= 0),
            subtotal NUMERIC NOT NULL CHECK (subtotal >= 0),
            UNIQUE (order_id, product_id),
            FOREIGN KEY (order_id) REFERENCES "Order"(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES product(id) ON DELETE RESTRICT
        )'
    );
    $pdo->exec(
        'CREATE UNIQUE INDEX IF NOT EXISTS one_draft_order_per_client_idx
         ON "Order"(client_id)
         WHERE status = \'draft\''
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS order_status_created_idx
         ON "Order"(status, created_at)'
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS order_line_product_idx
         ON "OrderLine"(product_id)'
    );

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

$foreignKeyErrors = $pdo->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);
if ($foreignKeyErrors !== []) {
    throw new RuntimeException('La migration a détecté des références étrangères invalides.');
}

echo 'Migration des commandes terminée.' . PHP_EOL;
