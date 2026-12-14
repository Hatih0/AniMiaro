<?php

<<<<<<< HEAD
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

=======
>>>>>>> fitahiana3
$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

<<<<<<< HEAD
foreach (['user', 'service', 'animal_client'] as $table) {
    $columns = $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('deleted_at', $columns, true)) {
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN deleted_at DATETIME');
    }
}

echo "Colonnes d’archivage logique ajoutées." . PHP_EOL;
=======
foreach (['service', 'product'] as $table) {
    $columns = $pdo->query("PRAGMA table_info(\"{$table}\")")->fetchAll(PDO::FETCH_ASSOC);
    $hasDeletedAt = false;
    foreach ($columns as $column) {
        if (($column['name'] ?? '') === 'deleted_at') {
            $hasDeletedAt = true;
            break;
        }
    }
    if (!$hasDeletedAt) {
        $pdo->exec("ALTER TABLE \"{$table}\" ADD COLUMN deleted_at DATETIME");
    }
}

echo "Migration des suppressions logiques terminée.\n";
>>>>>>> fitahiana3
