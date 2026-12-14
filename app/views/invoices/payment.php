<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$fieldError = static function (string $key) use ($paymentFieldErrors, $escape): void { if (!empty($paymentFieldErrors[$key])): ?><small class="field-error" role="alert"><?= $escape($paymentFieldErrors[$key]) ?></small><?php endif; };
$formatAmount = static fn ($amount): string => number_format((float) $amount, 2, ',', ' ') . ' Ar';
$paymentLabels = [
    'especes' => 'Espèces',
    'mobile_money' => 'Mobile money',
    'carte' => 'Carte bancaire',
    'virement' => 'Virement',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement de facture — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/secretary-header.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Paiement de la facture <?= $escape($invoice['reference']) ?></h2>
                        <p class="info-text"><?= $escape($invoice['client_name']) ?> · <?= $escape(date('d/m/Y', strtotime($invoice['invoice_date']))) ?></p>
                    </div>
                    <a class="btn btn-secondary" href="/secretaire/factures">Retour aux factures</a>
                </div>

                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($paymentError)): ?><div class="alert alert-error" role="alert"><?= $escape($paymentError) ?></div><?php endif; ?>

                <section class="table-container invoice-detail">
                    <h3>Détail de la facture</h3>
                    <?php $listState = $itemList['state']; $listStatuses = []; $listCategories = []; $listHasDate = $itemList['hasDate']; $listSortOptions = $itemList['sortOptions']; include __DIR__ . '/../partials/list-controls.php'; ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead><tr><th>Article</th><th>Type</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead>
                            <tbody>
                                <?php foreach ($invoice['items'] as $item): ?>
                                    <tr>
                                        <td><?= $escape($item['item_name']) ?></td>
                                        <td><?= $escape($item['item_type']) ?></td>
                                        <td><?= (int) $item['quantity'] ?></td>
                                        <td><?= $formatAmount($item['unit_price']) ?></td>
                                        <td><?= $formatAmount($item['subtotal']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
<<<<<<< HEAD
                                <?php if (!$invoice['items']): ?><tr><td colspan="4">Aucun résultat ne correspond à vos critères.</td></tr><?php endif; ?>
                                <tr><th colspan="3">Total</th><th><?= $formatAmount($invoice['total_amount']) ?></th></tr>
                                <tr><td colspan="3">Déjà payé</td><td><?= $formatAmount($invoice['paid_amount']) ?></td></tr>
                                <tr><th colspan="3">Reste à payer</th><th><?= $formatAmount($invoice['remaining_amount']) ?></th></tr>
=======
                                <tr><th colspan="4">Total</th><th><?= $formatAmount($invoice['total_amount']) ?></th></tr>
                                <tr><td colspan="4">Déjà payé</td><td><?= $formatAmount($invoice['paid_amount']) ?></td></tr>
                                <tr><th colspan="4">Reste à payer</th><th><?= $formatAmount($invoice['remaining_amount']) ?></th></tr>
>>>>>>> fitahiana3
                            </tbody>
                        </table>
                    </div>
                </section>

                <?php if ($invoice['payment_status'] === 'annulee'): ?>
                    <div class="alert alert-error" role="alert">Cette facture est annulée et ne peut pas recevoir de paiement.</div>
                <?php elseif ((float) $invoice['remaining_amount'] > 0): ?>
                    <section class="animal-form-card invoice-payment-card" aria-labelledby="payment-title">
                        <header class="animal-form-header"><h3 id="payment-title">Enregistrer un paiement aujourd’hui</h3></header>
                        <form method="POST" action="/secretaire/factures/<?= (int) $invoice['id'] ?>/paiement" class="register-form" data-disable-on-submit>
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <div class="register-fields">
                                <div class="form-group">
                                    <label for="amount">Montant reçu (Ar)</label>
                                    <input type="number" id="amount" name="amount" value="<?= $escape($paymentValues['amount']) ?>" min="0.01" max="<?= $escape(number_format((float) $invoice['remaining_amount'], 2, '.', '')) ?>" step="0.01" required>
                                    <?php $fieldError('amount'); ?>
                                    <small>Solde restant : <?= $formatAmount($invoice['remaining_amount']) ?></small>
                                </div>
                                <div class="form-group">
                                    <label for="payment_method">Mode de paiement (facultatif)</label>
                                    <select id="payment_method" name="payment_method">
                                        <option value="">Non précisé</option>
                                        <?php foreach ($paymentLabels as $value => $label): ?>
                                            <option value="<?= $escape($value) ?>" <?= $paymentValues['payment_method'] === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php $fieldError('payment_method'); ?>
                                </div>
                            </div>
                            <div class="animal-form-actions">
                                <button type="submit" class="btn btn-primary" data-submit-label="Enregistrement du paiement…">Enregistrer le paiement</button>
                            </div>
                        </form>
                    </section>
                <?php else: ?>
                    <div class="alert alert-success" role="status">Cette facture est entièrement réglée.</div>
                <?php endif; ?>

                <section class="invoice-payment-history">
                    <h3>Historique des paiements</h3>
                    <?php $listState = $paymentList['state']; $listStatuses = []; $listCategories = $paymentList['categories']; $listHasDate = $paymentList['hasDate']; $listSortOptions = $paymentList['sortOptions']; include __DIR__ . '/../partials/list-controls.php'; ?>
                    <?php if (empty($invoice['payments'])): ?>
                        <p><?= !empty($paymentList['state']['q']) || !empty($paymentList['state']['start_date']) || !empty($paymentList['state']['end_date']) || !empty($paymentList['state']['category']) ? 'Aucun résultat ne correspond à vos critères.' : 'Aucun paiement enregistré.' ?></p>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="data-table">
                                <thead><tr><th>Date</th><th>Montant</th><th>Mode</th></tr></thead>
                                <tbody>
                                    <?php foreach ($invoice['payments'] as $payment): ?>
                                        <tr>
                                            <td><?= $escape(date('d/m/Y H:i', strtotime($payment['payment_date']))) ?></td>
                                            <td><?= $formatAmount($payment['amount']) ?></td>
                                            <td><?= $escape($paymentLabels[$payment['payment_method'] ?? ''] ?? 'Non précisé') ?></td>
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
