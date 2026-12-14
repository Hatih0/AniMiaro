<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
    'draft' => 'Brouillon',
    'validated' => 'Validée',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée',
];
$invoiceStatusLabels = [
    'impayee' => 'Non payée',
    'partielle' => 'Partiellement payée',
    'payee' => 'Payée',
    'annulee' => 'Annulée',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes commandes — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <?php $currentUser = ['username' => $username, 'type' => 'client']; include __DIR__ . '/../partials/site-header.php'; ?>
    <main class="dashboard-main">
        <div class="dashboard-content">
            <div class="page-header">
                <div>
                    <h2>Mes commandes</h2>
                    <p class="info-text">Consultez vos commandes et les factures associées.</p>
                </div>
                <a class="btn btn-primary" href="/?store_category=products#shop">Parcourir les produits</a>
            </div>
            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
            <?php endif; ?>
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
            <?php endif; ?>
            <?php if (empty($orders)): ?>
                <div class="empty-state"><p>Vous n’avez pas encore passé de commande.</p></div>
            <?php else: ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr><th>Commande</th><th>Date</th><th>Statut</th><th>Facture</th><th>Total</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?= (int) $order['id'] ?></td>
                                    <td><?= $escape(date('d/m/Y H:i', strtotime($order['created_at']))) ?></td>
                                    <td><span class="badge <?= $order['status'] === 'delivered' ? 'badge-success' : 'badge-secondary' ?>"><?= $escape($statusLabels[$order['status']] ?? 'Inconnu') ?></span></td>
                                    <td><?= $escape($order['invoice_reference'] ?? '—') ?> · <?= $escape($invoiceStatusLabels[$order['invoice_status'] ?? ''] ?? '—') ?></td>
                                    <td><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                                    <td><a class="btn btn-secondary btn-small" href="/mes-commandes/<?= (int) $order['id'] ?>">Détail</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
