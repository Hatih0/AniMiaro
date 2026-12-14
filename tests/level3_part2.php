<?php

$pdo = new PDO('sqlite:' . __DIR__ . '/../app/database/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$failures = [];

$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")
    ->fetchAll(PDO::FETCH_COLUMN);
foreach (['product', 'service', 'user_preference', 'audit_log'] as $table) {
    if (!in_array($table, $tables, true)) {
        $failures[] = 'Table absente : ' . $table;
    }
}

$productColumns = array_column($pdo->query('PRAGMA table_info(product)')->fetchAll(PDO::FETCH_ASSOC), 'name');
if (!in_array('stock', $productColumns, true) || !in_array('deleted_at', $productColumns, true)) {
    $failures[] = 'Stock ou deleted_at absent de la table product.';
}

$preferenceColumns = array_column($pdo->query('PRAGMA table_info(user_preference)')->fetchAll(PDO::FETCH_ASSOC), 'name');
foreach (['user_id', 'language', 'notifications'] as $column) {
    if (!in_array($column, $preferenceColumns, true)) {
        $failures[] = 'Colonne préférence absente : ' . $column;
    }
}

$lowStockCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM product WHERE deleted_at IS NULL AND is_published = 1 AND stock <= 5'
)->fetchColumn();
if ($lowStockCount < 1) {
    $failures[] = 'Aucune alerte de stock bas disponible pour le test.';
}

$lateOrders = (int) $pdo->query(
    'SELECT COUNT(*) FROM "Order"
     WHERE status = \'validated\'
       AND datetime(created_at) < datetime(\'now\', \'-7 days\')'
)->fetchColumn();

$routes = file_get_contents(__DIR__ . '/../app/config/routes.php');
foreach (['/admin/corbeille', '/admin/journal', '/profil/preferences'] as $route) {
    if (strpos($routes, $route) === false) {
        $failures[] = 'Route absente : ' . $route;
    }
}

if ($failures !== []) {
    echo "ECHEC\n";
    foreach ($failures as $failure) {
        echo '- ' . $failure . PHP_EOL;
    }
    exit(1);
}

echo "SUCCES\n";
echo '- Corbeille et préférences présentes.' . PHP_EOL;
echo '- Alertes stock disponibles : ' . $lowStockCount . '.' . PHP_EOL;
echo '- Commandes validées en retard : ' . $lateOrders . '.' . PHP_EOL;
