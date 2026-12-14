<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS order_status_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER NOT NULL,
        old_status TEXT NOT NULL,
        new_status TEXT NOT NULL,
        changed_by INTEGER,
        changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES "Order"(id) ON DELETE CASCADE,
        FOREIGN KEY (changed_by) REFERENCES user(id)
    )'
);
$pdo->exec(
    'CREATE INDEX IF NOT EXISTS order_status_history_order_idx
     ON order_status_history(order_id, changed_at)'
);

$foreignKeyErrors = $pdo->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);
if ($foreignKeyErrors !== []) {
    throw new RuntimeException('La migration a détecté des références étrangères invalides.');
}

echo "Migration de l'historique des statuts terminée." . PHP_EOL;
