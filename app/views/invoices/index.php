<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$filterFieldError = static function (string $key) use ($filterFieldErrors, $escape): void { if (!empty($filterFieldErrors[$key])): ?><small class="field-error" role="alert"><?= $escape($filterFieldErrors[$key]) ?></small><?php endif; };
$formatAmount = static fn ($amount): string => number_format((float) $amount, 2, ',', ' ') . ' Ar';
$statusLabels = [
    'payee' => 'Payée',
    'partielle' => 'Partiellement payée',
    'impayee' => 'Non payée',
    'annulee' => 'Annulée',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factures — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/client-autocomplete.js" nonce="<?= $escape($csp_nonce ?? '') ?>" defer></script>
    <script src="/js/list-controls.js" defer></script>
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="dashboard-container">
        <?php if ($isAdmin): ?>
            <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <?php else: ?>
            <?php include __DIR__ . '/../partials/secretary-header.php'; ?>
        <?php endif; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Factures</h2>
                        <p class="info-text">Consultez les factures, les paiements reçus et les soldes restants.</p>
                    </div>
                    <?php if (!$isAdmin): ?>
                        <a class="btn btn-primary" href="/secretaire/factures/ajouter">Créer une facture</a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>

                <form method="GET" action="<?= $isAdmin ? '/admin/factures' : '/secretaire/factures' ?>" class="invoice-filters">
                    <div class="form-group">
                        <label for="q">Recherche</label>
                        <input type="search" id="q" name="q" value="<?= $escape($listState['q']) ?>" maxlength="200" placeholder="Référence, client ou service" data-search-debounce>
                    </div>
                    <div class="form-group">
                        <label for="start_date">Du</label>
                        <input type="date" id="start_date" name="start_date" value="<?= $escape($filters['start_date']) ?>">
                        <?php $filterFieldError('start_date'); ?>
                    </div>
                    <div class="form-group">
                        <label for="end_date">Au</label>
                        <input type="date" id="end_date" name="end_date" value="<?= $escape($filters['end_date']) ?>">
                        <?php $filterFieldError('end_date'); ?>
                    </div>
                    <div
                        class="form-group client-autocomplete"
                        data-client-autocomplete
                        data-search-url="<?= $isAdmin ? '/admin/clients/recherche' : '/secretaire/clients/recherche' ?>"
                    >
                        <label for="client_search">Client</label>
                        <input
                            type="search"
                            id="client_search"
                            name="client_label"
                            value="<?= $escape($filters['client_label']) ?>"
                            data-client-input
                            autocomplete="off"
                            maxlength="150"
                            placeholder="Tous les clients"
                        >
                        <input type="hidden" name="client_key" value="<?= $escape($filters['client_key']) ?>" data-client-key>
                        <?php $filterFieldError('client_key'); ?>
                        <div class="client-autocomplete-results" data-client-results role="listbox" aria-label="Suggestions de clients" hidden></div>
                        <p class="client-autocomplete-status" data-client-status aria-live="polite"></p>
                    </div>
                    <div class="form-group">
                        <label for="payment_status">Paiement</label>
                        <select id="payment_status" name="payment_status">
                            <option value="all" <?= $filters['payment_status'] === 'all' ? 'selected' : '' ?>>Tous les statuts</option>
                            <option value="paid" <?= $filters['payment_status'] === 'paid' ? 'selected' : '' ?>>Payées</option>
                            <option value="unpaid" <?= $filters['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Non payées (solde restant)</option>
                        </select>
                        <?php $filterFieldError('payment_status'); ?>
                    </div>
                    <div class="invoice-filter-actions">
                        <label>Trier par <select name="sort"><option value="">Ordre récent</option><?php foreach (['invoice_date'=>'Date', 'client_name'=>'Client', 'total_amount'=>'Total', 'payment_status'=>'Statut', 'reference'=>'Référence'] as $sortKey => $sortLabel): ?><option value="<?= $escape($sortKey) ?>" <?= $listState['sort'] === $sortKey ? 'selected' : '' ?>><?= $escape($sortLabel) ?></option><?php endforeach; ?></select></label>
                        <label>Sens <select name="dir"><option value="asc" <?= $listState['dir'] === 'asc' ? 'selected' : '' ?>>Croissant</option><option value="desc" <?= $listState['dir'] === 'desc' ? 'selected' : '' ?>>Décroissant</option></select></label>
                        <button class="btn btn-primary" type="submit">Filtrer</button>
                        <a class="btn btn-secondary" href="<?= $isAdmin ? '/admin/factures' : '/secretaire/factures' ?>">Réinitialiser</a>
                    </div>
                </form>

                <?php if (empty($invoices)): ?>
                    <div class="empty-state"><p>Aucune facture ne correspond à ces filtres.</p></div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Date</th>
                                    <th>Client</th>
                                    <th>Articles</th>
                                    <th>Total</th>
                                    <th>Payé</th>
                                    <th>Reste à payer</th>
                                    <th>Statut</th>
                                    <?php if (!$isAdmin): ?><th>Action</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoices as $invoice): ?>
                                    <tr>
                                        <td><?= $escape($invoice['reference']) ?></td>
                                        <td><?= $escape(date('d/m/Y', strtotime($invoice['invoice_date']))) ?></td>
                                        <td><?= $escape($invoice['client_name']) ?></td>
                                        <td><?= $escape($invoice['service_summary'] !== '' ? $invoice['service_summary'] : '—') ?></td>
                                        <td><?= $formatAmount($invoice['total_amount']) ?></td>
                                        <td><?= $formatAmount($invoice['paid_amount']) ?></td>
                                        <td><?= $formatAmount($invoice['remaining_amount']) ?></td>
                                        <td>
                                            <span class="badge <?= $invoice['payment_status'] === 'payee' ? 'badge-success' : ($invoice['payment_status'] === 'annulee' ? 'badge-cancelled' : 'badge-secondary') ?>">
                                                <?= $escape($statusLabels[$invoice['payment_status']] ?? 'Statut inconnu') ?>
                                            </span>
                                        </td>
                                        <?php if (!$isAdmin): ?>
                                            <td>
                                                <?php if ($invoice['payment_status'] === 'annulee'): ?>
                                                    <span>Annulée</span>
                                                <?php elseif ((float) $invoice['remaining_amount'] > 0): ?>
                                                    <a class="btn btn-secondary btn-small" href="/secretaire/factures/<?= (int) $invoice['id'] ?>/paiement">Enregistrer un paiement</a>
                                                <?php else: ?>
                                                    <span>Réglée</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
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
