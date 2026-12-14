<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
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
    <title>Commande #<?= (int) $order['id'] ?> — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <?php $currentUser = ['username' => $username, 'type' => 'client']; include __DIR__ . '/../partials/site-header.php'; ?>
    <main class="dashboard-main">
        <div class="dashboard-content">
            <div class="page-header">
                <div>
                    <h2>Commande #<?= (int) $order['id'] ?></h2>
                    <p class="info-text"><?= $escape(date('d/m/Y H:i', strtotime($order['created_at']))) ?> · <?= $escape($statusLabels[$order['status']] ?? 'Inconnu') ?></p>
                </div>
                <a class="btn btn-secondary" href="/mes-commandes">Retour à mes commandes</a>
            </div>
            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
            <?php endif; ?>
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
            <?php endif; ?>
            <section class="table-container invoice-detail">
                <h3>Articles commandés</h3>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
                        <tbody>
                            <?php foreach ($order['items'] as $item): ?>
                                <tr>
                                    <td><?= $escape($item['product_name']) ?></td>
                                    <td><?= (int) $item['quantity'] ?></td>
                                    <td><?= number_format((float) $item['unit_price'], 0, ',', ' ') ?> Ar</td>
                                    <td><?= number_format((float) $item['subtotal'], 0, ',', ' ') ?> Ar</td>
                                </tr>
                            <?php endforeach; ?>
                            <tr><th colspan="3">Total</th><th><?= number_format((float) $order['total_amount'], 0, ',', ' ') ?> Ar</th></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="admin-welcome">
                <h3>Facture</h3>
                <p><?= $escape($order['invoice_reference'] ?? 'Aucune facture') ?> · <?= $escape($invoiceStatusLabels[$order['invoice_status'] ?? ''] ?? '—') ?></p>
                <?php if (($order['invoice_status'] ?? '') === 'impayee'): ?>
                    <p>Le paiement de cette facture peut être effectué auprès du secrétariat de la clinique.</p>
                <?php endif; ?>
            </section>
            <section class="table-container invoice-detail">
                <h3>Historique des changements de statut</h3>
                <?php if (empty($order['statusHistory'])): ?>
                    <p>Aucun changement de statut enregistré.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead><tr><th>Ancien statut</th><th>Nouveau statut</th><th>Date</th></tr></thead>
                            <tbody>
                                <?php foreach ($order['statusHistory'] as $history): ?>
                                    <tr>
                                        <td><?= $escape($statusLabels[$history['old_status']] ?? 'Inconnu') ?></td>
                                        <td><?= $escape($statusLabels[$history['new_status']] ?? 'Inconnu') ?></td>
                                        <td><?= $escape(date('d/m/Y H:i', strtotime($history['changed_at']))) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</body>
</html>
