<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$columns = $pdo->query('PRAGMA table_info(service)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('image_path', $columns, true)) {
    $pdo->exec('ALTER TABLE service ADD COLUMN image_path TEXT');
}

echo "Migration des photos de services terminée." . PHP_EOL;
