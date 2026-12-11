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
                <?php if (empty($orders)): ?>
                    <div class="empty-state"><p>Aucune commande n’a encore été créée.</p></div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Statut</th><th>Facture</th><th>Total</th><th>Action</th></tr></thead>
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
</html>
