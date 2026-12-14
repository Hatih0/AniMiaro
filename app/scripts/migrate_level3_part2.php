<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$pdo = new PDO('sqlite:' . __DIR__ . '/../database/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$columns = $pdo->query('PRAGMA table_info(product)')->fetchAll(PDO::FETCH_ASSOC);
if (!in_array('stock', array_column($columns, 'name'), true)) {
    $pdo->exec('ALTER TABLE product ADD COLUMN stock INTEGER NOT NULL DEFAULT 0');
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS user_preference (
        user_id INTEGER PRIMARY KEY,
        language TEXT NOT NULL DEFAULT \'fr\' CHECK (language IN (\'fr\', \'mg\')),
        notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
        FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
    )'
);

$pdo->exec(
    'INSERT OR IGNORE INTO user_preference (user_id, language, notifications)
     SELECT id, \'fr\', 1 FROM user'
);

echo "Migration niveau 3 partie 2 terminée." . PHP_EOL;
