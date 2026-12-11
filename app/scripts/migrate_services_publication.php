<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$columns = $pdo->query('PRAGMA table_info(service)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('is_published', $columns, true)) {
    $pdo->exec('ALTER TABLE service ADD COLUMN is_published INTEGER NOT NULL DEFAULT 1');
}

$pdo->exec(
    'CREATE INDEX IF NOT EXISTS idx_service_is_published ON service (is_published)'
);

echo "Migration de publication des services terminée." . PHP_EOL;
