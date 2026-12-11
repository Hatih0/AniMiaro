<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$databaseFile = __DIR__ . '/../database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS client_partielle (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name TEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )'
);

$invoiceInfo = $pdo->query('PRAGMA table_info(invoice)')->fetchAll(PDO::FETCH_ASSOC);
$invoiceColumns = array_column($invoiceInfo, 'name');
$clientIdColumn = null;
foreach ($invoiceInfo as $column) {
    if ($column['name'] === 'client_id') {
        $clientIdColumn = $column;
        break;
    }
}

$needsInvoiceRebuild = !in_array('client_partielle_id', $invoiceColumns, true)
    || ($clientIdColumn !== null && (int) $clientIdColumn['notnull'] === 1);

if ($needsInvoiceRebuild) {
    $partialClientSelect = in_array('client_partielle_id', $invoiceColumns, true)
        ? 'client_partielle_id'
        : 'NULL';

    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->beginTransaction();
    try {
        $pdo->exec(
            'CREATE TABLE invoice_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reference TEXT NOT NULL UNIQUE,
                client_id INTEGER,
                client_partielle_id INTEGER,
                invoice_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                total_amount NUMERIC NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT \'impayee\',
                CHECK (
                    (client_id IS NOT NULL AND client_partielle_id IS NULL)
                    OR (client_id IS NULL AND client_partielle_id IS NOT NULL)
                ),
                FOREIGN KEY (client_id) REFERENCES user(id),
                FOREIGN KEY (client_partielle_id) REFERENCES client_partielle(id)
            )'
        );
        $pdo->exec(
            'INSERT INTO invoice_new (id, reference, client_id, client_partielle_id, invoice_date, total_amount, status)
             SELECT id, reference, client_id, ' . $partialClientSelect . ', invoice_date, total_amount, status FROM invoice'
        );
        $pdo->exec('DROP TABLE invoice');
        $pdo->exec('ALTER TABLE invoice_new RENAME TO invoice');
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pdo->exec('PRAGMA foreign_keys = ON');
        throw $exception;
    }
    $pdo->exec('PRAGMA foreign_keys = ON');
}

$detailColumns = $pdo->query('PRAGMA table_info(invoice_detail)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('appointment_id', $detailColumns, true)) {
    $pdo->exec('ALTER TABLE invoice_detail ADD COLUMN appointment_id INTEGER REFERENCES appointment(id)');
}
$pdo->exec(
    'CREATE UNIQUE INDEX IF NOT EXISTS invoice_detail_appointment_unique
     ON invoice_detail(appointment_id)
     WHERE appointment_id IS NOT NULL'
);

$foreignKeyErrors = $pdo->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);
if ($foreignKeyErrors !== []) {
    throw new RuntimeException('La migration a détecté des références étrangères invalides.');
}

echo 'Migration des clients partiels et de la facturation des rendez-vous terminée.' . PHP_EOL;
