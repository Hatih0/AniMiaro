<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

foreach (['user', 'service', 'animal_client'] as $table) {
    $columns = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('deleted_at', $columns, true)) {
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN deleted_at DATETIME');
    }
}

echo "Colonnes d’archivage logique ajoutées." . PHP_EOL;
