<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$formatAmount = static fn ($amount): string => number_format((float) $amount, 0, ',', ' ') . ' Ar';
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
$transitions = [
    'draft' => ['cancelled'],
    'validated' => ['delivered', 'cancelled'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande #<?= (int) $order['id'] ?> — Administration AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Commande #<?= (int) $order['id'] ?></h2>
                        <p class="info-text"><?= $escape($order['client_name']) ?> · <?= $escape(date('d/m/Y H:i', strtotime($order['created_at']))) ?></p>
                    </div>
                    <a class="btn btn-secondary" href="/admin/commandes">Retour aux commandes</a>
                </div>
                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>
                <section class="admin-welcome">
                    <p><strong>Statut :</strong> <?= $escape($statusLabels[$order['status']] ?? 'Inconnu') ?></p>
                    <p><strong>Facture :</strong> <?= $escape($order['invoice_reference'] ?? 'Aucune') ?> · <?= $escape($invoiceStatusLabels[$order['invoice_status'] ?? ''] ?? '—') ?></p>
                    <?php if (!empty($transitions[$order['status']])): ?>
                        <form method="POST" action="/admin/commandes/<?= (int) $order['id'] ?>/statut" class="order-status-form">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <label for="status">Changer le statut</label>
                            <select id="status" name="status" required>
                                <?php foreach ($transitions[$order['status']] as $status): ?>
                                    <option value="<?= $escape($status) ?>"><?= $escape($statusLabels[$status]) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary" type="submit">Enregistrer</button>
                        </form>
                        <?php if ($order['status'] === 'validated'): ?>
                            <small>L’annulation est refusée si un paiement a déjà été enregistré sur la facture.</small>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
                <section class="table-container invoice-detail">
                    <h3>Articles</h3>
                    <div class="table-container">
                        <table class="data-table">
                            <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
                            <tbody>
                                <?php foreach ($order['items'] as $item): ?>
                                    <tr>
                                        <td><?= $escape($item['product_name']) ?></td>
                                        <td><?= (int) $item['quantity'] ?></td>
                                        <td><?= $formatAmount($item['unit_price']) ?></td>
                                        <td><?= $formatAmount($item['subtotal']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr><th colspan="3">Total de la commande</th><th><?= $formatAmount($order['total_amount']) ?></th></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="table-container invoice-detail">
                    <h3>Historique des changements de statut</h3>
                    <?php if (empty($order['statusHistory'])): ?>
                        <p>Aucun changement de statut enregistré.</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="data-table">
                                <thead><tr><th>Ancien statut</th><th>Nouveau statut</th><th>Utilisateur</th><th>Date</th></tr></thead>
                                <tbody>
                                    <?php foreach ($order['statusHistory'] as $history): ?>
                                        <tr>
                                            <td><?= $escape($statusLabels[$history['old_status']] ?? 'Inconnu') ?></td>
                                            <td><?= $escape($statusLabels[$history['new_status']] ?? 'Inconnu') ?></td>
                                            <td><?= $escape($history['changed_by_name'] ?? 'Utilisateur supprimé') ?></td>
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
    </div>
</body>
</html>
