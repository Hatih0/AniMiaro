<?php

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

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
