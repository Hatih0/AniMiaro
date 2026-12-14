<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
    'draft' => 'Brouillon',
    'validated' => 'Validée',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commandes — Administration AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Gestion des commandes</h2>
                        <p class="info-text">Consultez les commandes clients, leur statut et les articles commandés.</p>
                    </div>
                </div>
                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>
                <form method="GET" action="/admin/commandes" class="invoice-filters" id="order-filters">
                    <div class="filter-field">
                        <label for="q">Recherche</label>
                        <input type="search" id="q" name="q" value="<?= $escape($filters['q']) ?>" placeholder="Commande, client ou facture">
                    </div>
                    <div class="filter-field">
                        <label for="status">Statut</label>
                        <select id="status" name="status">
                            <option value="all">Tous</option>
                            <?php foreach ($statusLabels as $key => $label): ?>
                                <option value="<?= $escape($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= $escape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="start_date">Du</label>
                        <input type="date" id="start_date" name="start_date" value="<?= $escape($filters['start_date']) ?>">
                    </div>
                    <div class="filter-field">
                        <label for="end_date">Au</label>
                        <input type="date" id="end_date" name="end_date" value="<?= $escape($filters['end_date']) ?>">
                    </div>
                    <input type="hidden" name="sort" value="<?= $escape($filters['sort']) ?>">
                    <input type="hidden" name="direction" value="<?= $escape($filters['direction']) ?>">
                    <div class="invoice-filter-actions">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a class="btn btn-secondary" href="/admin/commandes">Réinitialiser</a>
                    </div>
                </form>
                <?php
                $sortLink = static function (string $column, string $label) use ($filters, $escape): string {
                    $direction = $filters['sort'] === $column && $filters['direction'] === 'asc' ? 'desc' : 'asc';
                    $params = $filters;
                    $params['sort'] = $column;
                    $params['direction'] = $direction;
                    return '<a href="/admin/commandes?' . http_build_query($params) . '">' . $escape($label) . '</a>';
                };
                ?>
                <?php if (empty($orders)): ?>
                    <div class="empty-state"><p>Aucune commande ne correspond aux critères sélectionnés.</p></div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead><tr>
                                <th><?= $sortLink('id', 'Commande') ?></th>
                                <th><?= $sortLink('client', 'Client') ?></th>
                                <th><?= $sortLink('date', 'Date') ?></th>
                                <th><?= $sortLink('status', 'Statut') ?></th>
                                <th>Facture</th>
                                <th><?= $sortLink('total', 'Total') ?></th>
                                <th>Action</th>
                            </tr></thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td>#<?= (int) $order['id'] ?></td>
                                        <td><?= $escape($order['client_name']) ?></td>
                                        <td><?= $escape(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                                        <td><span class="badge <?= $order['status'] === 'delivered' ? 'badge-success' : 'badge-secondary' ?>"><?= $escape($statusLabels[$order['status']] ?? 'Inconnu') ?></span></td>
                                        <td><?= $escape($order['invoice_reference'] ?? '—') ?></td>
                                        <td><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                                        <td><a class="btn btn-secondary btn-small" href="/admin/commandes/<?= (int) $order['id'] ?>">Détail</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
<script>
(function () {
    var form = document.getElementById('order-filters');
    var search = document.getElementById('q');
    var timer;
    if (!form || !search) return;
    search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { form.submit(); }, 500);
    });
})();
</script>
</html>
