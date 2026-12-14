<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/models/OrderModel.php';

use app\models\OrderModel;

$failures = [];
$databaseFile = __DIR__ . '/../app/database/database.sqlite';
$pdo = new PDO('sqlite:' . $databaseFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$table = $pdo->query(
    "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'order_status_history'"
)->fetchColumn();
if ((int) $table !== 1) {
    $failures[] = 'La table order_status_history est absente.';
}

$historyColumns = $pdo->query('PRAGMA table_info(order_status_history)')
    ->fetchAll(PDO::FETCH_COLUMN, 1);
$requiredColumns = ['order_id', 'old_status', 'new_status', 'changed_by', 'changed_at'];
foreach ($requiredColumns as $column) {
    if (!in_array($column, $historyColumns, true)) {
        $failures[] = 'La colonne d’historique ' . $column . ' est absente.';
    }
}

$sensitiveNames = array_filter($historyColumns, static function (string $column): bool {
    return stripos($column, 'password') !== false
        || stripos($column, 'token') !== false;
});
if ($sensitiveNames !== []) {
    $failures[] = 'Une donnée sensible est présente dans le schéma d’historique.';
}

$transitions = OrderModel::getAllowedStatusTransitions();
if (!in_array('cancelled', $transitions['draft'], true)) {
    $failures[] = 'L’annulation d’un brouillon n’est pas autorisée.';
}
if (!in_array('delivered', $transitions['validated'], true)) {
    $failures[] = 'Le passage de validée à livrée n’est pas autorisé.';
}
if (!in_array('cancelled', $transitions['validated'], true)) {
    $failures[] = 'L’annulation d’une commande validée n’est pas autorisée.';
}
if ($transitions['delivered'] !== [] || $transitions['cancelled'] !== []) {
    $failures[] = 'Une commande livrée ou annulée doit être finale.';
}

if ($failures !== []) {
    echo "ECHEC\n";
    foreach ($failures as $failure) {
        echo '- ' . $failure . PHP_EOL;
    }
    exit(1);
}

echo "SUCCES\n";
echo "- Historique des statuts conforme.\n";
echo "- Transitions refusées aux statuts finaux.\n";
echo "- Aucun champ mot de passe ou jeton dans l’historique.\n";
