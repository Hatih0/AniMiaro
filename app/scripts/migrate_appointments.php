<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$columns = $pdo->query('PRAGMA table_info(appointment)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('veterinarian_id', $columns, true)) {
    $pdo->exec('ALTER TABLE appointment ADD COLUMN veterinarian_id INTEGER REFERENCES user(id)');
}

$pdo->exec(
    'CREATE INDEX IF NOT EXISTS idx_appointment_veterinarian_status_date ON appointment (veterinarian_id, status, appointment_date)'
);

echo "Migration des rendez-vous terminée." . PHP_EOL;
